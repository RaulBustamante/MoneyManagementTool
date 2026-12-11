<?php

namespace App\Services\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\InstallmentPlan;
use App\Models\PaymentLink;
use App\Models\ScheduledPayment;
use App\Models\Transaction;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The only writer of transactions. Every transaction is a set of postings that add up to zero in MXN
 * (RN-01, D-04); replays with the same client_uuid return the original (offline sync); nothing is
 * deleted: voiding marks voided_at and the transaction stops counting everywhere (RN-18, D-21).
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
                $existing = Transaction::query()->withoutGlobalScopes()
                    ->where('ledger_id', $draft->ledgerId)
                    ->where('client_uuid', $draft->clientUuid)
                    ->first();
                if ($existing !== null) {
                    $recorded[] = $existing;

                    continue;
                }

                $this->assertTargetsBelongToLedger($draft);
                $recorded[] = $this->persist($draft);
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
     */
    public function void(Transaction $transaction, string $reason, ?int $userId = null): Transaction
    {
        if ($transaction->isVoided()) {
            return $transaction;
        }

        return DB::transaction(function () use ($transaction, $reason, $userId): Transaction {
            $group = $transaction->transfer_group_id === null
                ? collect([$transaction])
                : Transaction::query()->withoutGlobalScopes()
                    ->where('transfer_group_id', $transaction->transfer_group_id)
                    ->whereNull('voided_at')
                    ->get();

            foreach ($group as $member) {
                $member->forceFill(['voided_at' => now(), 'void_reason' => Str::limit($reason, 250)])->save();
                $this->_audit->record($member, 'voided', ['reason' => Str::limit($reason, 250)], $userId);
            }

            $this->_settler->refresh(
                PaymentLink::query()->withoutGlobalScopes()
                    ->whereIn('transaction_id', $group->pluck('id'))
                    ->pluck('scheduled_payment_id')
                    ->all()
            );

            return $transaction->refresh();
        });
    }

    /**
     * Editing is voiding plus recording the corrected version, so history stays intact (RN-18)
     * and every total recalculates by itself (RN-19).
     */
    public function amend(Transaction $original, TransactionDraft $replacement, string $reason, ?int $userId = null): Transaction
    {
        return DB::transaction(function () use ($original, $replacement, $reason, $userId): Transaction {
            $this->void($original, $reason, $userId);

            return $this->record($replacement->withReplacement($original->id, (string) Str::uuid()));
        });
    }

    private function persist(TransactionDraft $draft): Transaction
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

        $accounts = Account::query()->withoutGlobalScopes()->whereIn('id', $accountIds)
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
            if ($ids !== [] && $model::query()->withoutGlobalScopes()->whereIn('id', $ids)->where('ledger_id', $draft->ledgerId)->count() !== count($ids)) {
                throw new InvalidTransaction("Every {$label} must belong to the transaction ledger.");
            }
        }
    }
}
