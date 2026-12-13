<?php

namespace App\Services\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Models\Cycle;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\InstallmentPlan;
use App\Models\PaymentLink;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The only writer of transactions. Every transaction is a set of postings that add up to zero in MXN
 * (RN-01, D-04); a replay with the same client uuid and the same content returns the original
 * (offline sync); nothing is deleted: voiding marks voided_at and the transaction stops counting
 * everywhere (RN-18, D-21).
 */
final class TransactionService
{
    public function __construct(
        private readonly ScheduledPaymentSettler $_settler,
        private readonly AuditLogger $_audit,
    ) {}

    public function record(TransactionDraft $draft): Transaction
    {
        return $this->recordGroup([$draft])[0];
    }

    /**
     * A request retried after a lost response finds what it already recorded, before rebuilding a
     * draft that depends on balances the first attempt changed. The same uuid with another date,
     * account or amount is a conflict, never a silent success.
     */
    public function replayOf(int $ledgerId, string $clientUuid, string $on, int $accountId, int $accountCents): ?Transaction
    {
        $existing = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->where('client_uuid', $clientUuid)->first();
        if ($existing === null) {
            return null;
        }
        $same = $existing->occurred_on->toDateString() === $on
            && $existing->postings()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->where('account_id', $accountId)->where('amount_cents', $accountCents)->exists();

        return $same ? $existing : throw new ConflictingReplay($clientUuid);
    }

    /**
     * Records several drafts atomically (for example both sides of an owner draw).
     *
     * @param  list<TransactionDraft>  $drafts
     * @return list<Transaction>
     */
    public function recordGroup(array $drafts): array
    {
        foreach ($drafts as $draft) {
            $this->assertBalanced($draft);
        }

        return DB::transaction(function () use ($drafts): array {
            $recorded = [];
            $touchedPayments = [];

            foreach ($drafts as $draft) {
                $fingerprint = $draft->fingerprint();
                $existing = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                    ->where('ledger_id', $draft->ledgerId)
                    ->where('client_uuid', $draft->clientUuid)
                    ->first();
                if ($existing !== null) {
                    if ($existing->fingerprint !== null && $existing->fingerprint !== $fingerprint) {
                        throw new ConflictingReplay($draft->clientUuid);
                    }
                    $recorded[] = $existing;

                    continue;
                }

                $this->assertTargetsBelongToLedger($draft);
                $recorded[] = $this->persist($draft, $fingerprint);
                foreach ($draft->paymentLines as $line) {
                    $touchedPayments[] = $line->scheduledPaymentId;
                }
            }

            $this->_settler->refresh($touchedPayments);

            return $recorded;
        });
    }

    /**
     * Voids a transaction and, if it belongs to a group (owner draw, contribution), the whole group.
     * The reason is stored encrypted; the audit log only records that it was voided (NFR-04).
     */
    public function void(Transaction $transaction, string $reason, ?int $userId = null): Transaction
    {
        if ($transaction->isVoided()) {
            return $transaction;
        }

        return DB::transaction(function () use ($transaction, $reason, $userId): Transaction {
            $group = $transaction->transfer_group_id === null
                ? collect([$transaction])
                : Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                    ->where('transfer_group_id', $transaction->transfer_group_id)
                    ->whereNull('voided_at')
                    ->get();

            foreach ($group as $member) {
                $member->forceFill(['voided_at' => now(), 'void_reason' => Str::limit($reason, 250)])->save();
                $this->_audit->record($member, 'voided', ['type' => $member->type->value], $userId);
            }

            $this->_settler->refresh(
                PaymentLink::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                    ->whereIn('transaction_id', $group->pluck('id'))
                    ->pluck('scheduled_payment_id')
                    ->all()
            );

            return $transaction->refresh();
        });
    }

    /**
     * Editing is voiding plus recording the corrected version, so history stays intact (RN-18)
     * and every total recalculates by itself (RN-19). Pass a closure to build the replacement
     * after the original stops counting (needed when the draft depends on balances).
     * A retried edit returns the replacement it already recorded.
     *
     * @param  TransactionDraft|Closure(): TransactionDraft  $replacement
     */
    public function amend(Transaction $original, TransactionDraft|Closure $replacement, string $reason, ?int $userId = null): Transaction
    {
        if ($original->transfer_group_id !== null) {
            throw new InvalidTransaction('Linked transactions are voided and recorded again as a group, not edited one side at a time.');
        }
        if (InstallmentPlan::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('purchase_transaction_id', $original->id)->exists()) {
            throw new InvalidTransaction('An installment purchase is voided and recorded again, so its billed installments stay consistent.');
        }

        return DB::transaction(function () use ($original, $replacement, $reason, $userId): Transaction {
            $previous = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->where('replaces_transaction_id', $original->id)->first();
            if ($original->isVoided() && $previous !== null) {
                return $previous;
            }
            if ($original->isVoided()) {
                throw new InvalidTransaction('A voided movement is not edited.');
            }

            $this->void($original, $reason, $userId);
            $draft = $replacement instanceof Closure ? $replacement() : $replacement;
            $new = $this->record($draft->replacing($original->id));

            // A pay deposit keeps its cycle when it is edited (RN-09).
            Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->where('pay_transaction_id', $original->id)
                ->update(['pay_transaction_id' => $new->id, 'started_on' => $new->occurred_on->toDateString()]);

            return $new;
        });
    }

    private function persist(TransactionDraft $draft, string $fingerprint): Transaction
    {
        $transaction = Transaction::create([
            'ledger_id' => $draft->ledgerId,
            'occurred_on' => $draft->occurredOn,
            'type' => $draft->type,
            'planned' => $draft->planned,
            'installment_months' => $draft->installment?->months,
            'note' => $draft->note,
            'transfer_group_id' => $draft->transferGroupId,
            'client_uuid' => $draft->clientUuid,
            'fingerprint' => $fingerprint,
            'replaces_transaction_id' => $draft->replacesTransactionId,
        ]);

        foreach ($draft->postings as $line) {
            $transaction->postings()->create([
                'ledger_id' => $draft->ledgerId,
                'account_id' => $line->accountId,
                'category_id' => $line->categoryId,
                'amount_cents' => $line->amountCents,
                'currency' => $line->currency,
                'fx_rate' => $line->fxRate,
                'fx_date' => $line->fxDate,
                'fx_source' => $line->fxSource,
                'amount_mxn_cents' => $line->mxnCents(),
            ]);
        }

        foreach ($draft->envelopeLines as $line) {
            EnvelopeEntry::create([
                'ledger_id' => $draft->ledgerId,
                'envelope_id' => $line->envelopeId,
                'transaction_id' => $transaction->id,
                'amount_cents' => $line->amountCents,
                'entry_on' => $line->entryOn ?? $draft->occurredOn,
                'reason' => $line->reason,
                'consumes_through' => $line->consumesThrough,
            ]);
        }

        foreach ($draft->paymentLines as $line) {
            PaymentLink::create([
                'ledger_id' => $draft->ledgerId,
                'scheduled_payment_id' => $line->scheduledPaymentId,
                'transaction_id' => $transaction->id,
                'amount_cents' => $line->amountCents,
            ]);
        }

        if ($draft->installment !== null) {
            InstallmentPlan::create([
                'ledger_id' => $draft->ledgerId,
                'debt_id' => $draft->installment->debtId,
                'purchase_transaction_id' => $transaction->id,
                'description' => $draft->installment->description,
                'total_cents' => $draft->installment->totalCents,
                'monthly_cents' => $draft->installment->monthlyCents,
                'months' => $draft->installment->months,
                'currency' => $draft->installment->currency,
            ]);
        }

        $this->_audit->record($transaction, 'created', ['type' => $draft->type->value, 'occurred_on' => $draft->occurredOn]);

        return $transaction;
    }

    private function assertBalanced(TransactionDraft $draft): void
    {
        if ($draft->postings === []) {
            throw new InvalidTransaction('A transaction needs at least one posting.');
        }

        $sum = 0;
        foreach ($draft->postings as $line) {
            if (($line->accountId === null) === ($line->categoryId === null)) {
                throw new InvalidTransaction('Each posting targets exactly one account or one category.');
            }
            if ($line->amountCents === 0 && $line->mxnCents() === 0) {
                throw new InvalidTransaction('A posting cannot be empty.');
            }
            $sum += $line->mxnCents();
        }

        if ($sum !== 0) {
            throw InvalidTransaction::unbalanced($sum);
        }
    }

    private function assertTargetsBelongToLedger(TransactionDraft $draft): void
    {
        $accountIds = array_values(array_unique(array_filter(array_map(fn (PostingLine $l) => $l->accountId, $draft->postings))));
        $categoryIds = array_values(array_unique(array_filter(array_map(fn (PostingLine $l) => $l->categoryId, $draft->postings))));
        $envelopeIds = array_values(array_unique(array_map(fn (EnvelopeLine $l) => $l->envelopeId, $draft->envelopeLines)));
        $paymentIds = array_values(array_unique(array_map(fn (PaymentLine $l) => $l->scheduledPaymentId, $draft->paymentLines)));

        $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereIn('id', $accountIds)
            ->where('ledger_id', $draft->ledgerId)->get(['id', 'currency'])->keyBy('id');
        if ($accounts->count() !== count($accountIds)) {
            throw new InvalidTransaction('Every account must belong to the transaction ledger.');
        }
        foreach ($draft->postings as $line) {
            if ($line->accountId !== null && $accounts[$line->accountId]->currency !== $line->currency) {
                throw new InvalidTransaction('A posting must use its account currency.');
            }
        }

        $checks = [
            [Category::class, $categoryIds, 'category'],
            [Envelope::class, $envelopeIds, 'envelope'],
            [ScheduledPayment::class, $paymentIds, 'commitment'],
        ];
        foreach ($checks as [$model, $ids, $label]) {
            if ($ids !== [] && $model::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereIn('id', $ids)->where('ledger_id', $draft->ledgerId)->count() !== count($ids)) {
                throw new InvalidTransaction("Every {$label} must belong to the transaction ledger.");
            }
        }
    }
}
