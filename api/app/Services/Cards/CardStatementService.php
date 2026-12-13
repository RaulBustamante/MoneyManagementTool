<?php

namespace App\Services\Cards;

use App\Enums\ScheduledPaymentStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\InstallmentPlan;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Transactions\DebtComposer;
use App\Services\Transactions\ScheduledPaymentSettler;
use App\Services\Transactions\TransactionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registers a card statement: its payment goes to the agenda and replaces what older statements
 * left unpaid (the new one already includes it, RN-01); the bank charges are booked on the cut date
 * (RN-07); and the "meses sin intereses" installments the cuts include enter the card envelope (RN-05).
 */
final class CardStatementService
{
    public function __construct(
        private readonly DebtComposer $_composer,
        private readonly TransactionService $_transactions,
        private readonly ScheduledPaymentSettler $_settler,
    ) {}

    public function register(Debt $card, StatementData $data): CardStatement
    {
        if (! $card->isCreditCard()) {
            throw new \DomainException('Only credit cards have statements.');
        }

        return DB::transaction(function () use ($card, $data): CardStatement {
            $statement = CardStatement::create([
                'ledger_id' => $card->ledger_id,
                'debt_id' => $card->id,
                'cut_on' => $data->cutOn,
                'due_on' => $data->dueOn,
                'statement_balance_cents' => $data->statementBalanceCents,
                'minimum_payment_cents' => $data->minimumPaymentCents,
                'no_interest_payment_cents' => $data->noInterestPaymentCents,
                'planned_payment_cents' => $data->plannedPaymentCents,
                'interest_cents' => $data->interestCents,
                'interest_vat_cents' => $data->interestVatCents,
                'fees_cents' => $data->feesCents,
                'credit_limit_cents' => $data->creditLimitCents,
                'currency' => $card->currency,
            ]);

            $payment = ScheduledPayment::create([
                'ledger_id' => $card->ledger_id,
                'debt_id' => $card->id,
                'card_statement_id' => $statement->id,
                'name' => null,
                'due_on' => $data->dueOn,
                'amount_cents' => $data->agendaCents(),
                'currency' => $card->currency,
            ]);
            $this->_settler->refresh([$payment->id]); // a statement with nothing to pay is settled from the start
            $this->supersedeOlderStatements($card, $statement, $payment);

            if (! $this->isInsideKnownBalance($card, $data->cutOn)) {
                $this->bookCharges($card, $statement, $data);
            }
            $this->syncInstallments($card);

            return $statement;
        });
    }

    /**
     * Fixes a statement that was typed wrong. The cut stays; charges are voided and booked again only
     * when they changed, so the history keeps both versions (RN-18).
     */
    public function correct(CardStatement $statement, StatementData $data): CardStatement
    {
        if ($statement->cut_on->toDateString() !== $data->cutOn) {
            throw new \DomainException('The cut date of a statement does not change.');
        }

        return DB::transaction(function () use ($statement, $data): CardStatement {
            $card = Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($statement->debt_id);
            $chargesChanged = [$statement->interest_cents, $statement->interest_vat_cents, $statement->fees_cents]
                !== [$data->interestCents, $data->interestVatCents, $data->feesCents];

            $statement->forceFill([
                'due_on' => $data->dueOn,
                'statement_balance_cents' => $data->statementBalanceCents,
                'minimum_payment_cents' => $data->minimumPaymentCents,
                'no_interest_payment_cents' => $data->noInterestPaymentCents,
                'planned_payment_cents' => $data->plannedPaymentCents,
                'interest_cents' => $data->interestCents,
                'interest_vat_cents' => $data->interestVatCents,
                'fees_cents' => $data->feesCents,
                'credit_limit_cents' => $data->creditLimitCents,
            ])->save();

            $payment = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->where('card_statement_id', $statement->id)->firstOrFail();
            $payment->forceFill(['due_on' => $data->dueOn, 'amount_cents' => $data->agendaCents()])->save();
            $this->_settler->refresh([$payment->id]);

            if ($chargesChanged) {
                $previous = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->find($statement->charges_transaction_id);
                if ($previous !== null) {
                    $this->_transactions->void($previous, 'Corrección del estado de cuenta');
                    $statement->forceFill(['charges_transaction_id' => null])->save();
                }
                if ($previous !== null || ! $this->isInsideKnownBalance($card, $data->cutOn)) {
                    $this->bookCharges($card, $statement, $data);
                }
            }

            return $statement;
        });
    }

    /**
     * Bills every installment the registered cuts include, whatever the order in which purchases and
     * statements were captured: the k-th cut on or after the purchase date carries installment k.
     * Call it after recording an installment purchase as well. Installments billed before the app knew the
     * card (prior_count) are already inside its opening balance and are not set aside again.
     */
    public function syncInstallments(Debt $card): void
    {
        $envelope = Envelope::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('debt_id', $card->id)->firstOrFail();
        $cuts = CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $card->id)->orderBy('cut_on')
            ->pluck('cut_on')->map(fn ($cut) => substr((string) $cut, 0, 10))->all();
        $plans = InstallmentPlan::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $card->id)
            ->whereColumn('billed_count', '<', 'months')
            ->whereIn('purchase_transaction_id', Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->select('id')->whereNull('voided_at'))
            ->with(['purchase' => fn ($q) => $q->withoutGlobalScope(OwnedByAuthenticatedUser::class)])
            ->get();

        foreach ($plans as $plan) {
            $purchasedOn = $plan->purchase->occurred_on->toDateString();
            $due = array_slice(array_values(array_filter($cuts, fn (string $cut) => $cut >= $purchasedOn)), 0, $plan->months);
            while ($plan->billed_count - $plan->prior_count < count($due) && ! $plan->isFinished()) {
                // Tied to the purchase: if the purchase is voided, its installments stop counting (RN-18).
                EnvelopeEntry::create([
                    'ledger_id' => $card->ledger_id,
                    'envelope_id' => $envelope->id,
                    'transaction_id' => $plan->purchase_transaction_id,
                    'amount_cents' => $plan->nextInstallmentCents(),
                    'entry_on' => $due[$plan->billed_count - $plan->prior_count],
                    'reason' => 'installment',
                ]);
                $plan->forceFill(['billed_count' => $plan->billed_count + 1])->save();
            }
        }
    }

    /**
     * A balance copied from the bank on or after the cut (opening balance or reconciliation) already
     * carries the charges of that cut: booking them again would make the debt look larger (RN-07).
     */
    private function isInsideKnownBalance(Debt $card, string $cutOn): bool
    {
        return Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $card->ledger_id)
            ->whereIn('type', [TransactionType::OpeningBalance->value, TransactionType::Adjustment->value])
            ->whereNull('voided_at')
            ->whereDate('occurred_on', '>=', $cutOn)
            ->whereHas('postings', fn ($q) => $q->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('account_id', $card->account_id))
            ->exists();
    }

    private function bookCharges(Debt $card, CardStatement $statement, StatementData $data): void
    {
        if ($data->chargesCents() === 0) {
            return;
        }

        $cardAccount = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($card->account_id);
        $charges = $this->_transactions->record($this->_composer->cardCharges(
            $cardAccount, $data->interestCents, $data->interestVatCents, $data->feesCents, $data->cutOn, (string) Str::uuid(),
        ));
        $statement->forceFill(['charges_transaction_id' => $charges->id])->save();
    }

    private function supersedeOlderStatements(Debt $card, CardStatement $statement, ScheduledPayment $payment): void
    {
        $open = fn () => ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $card->id)
            ->whereNotNull('card_statement_id')
            ->whereNull('superseded_by_statement_id')
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value);
        $statements = fn () => CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->where('debt_id', $card->id);

        $open()->where('id', '!=', $payment->id)
            ->whereIn('card_statement_id', $statements()->whereDate('cut_on', '<', $statement->cut_on->toDateString()))
            ->update(['superseded_by_statement_id' => $statement->id]);

        // An older statement captured late is already included in a newer one.
        $newer = $statements()->whereDate('cut_on', '>', $statement->cut_on->toDateString())->orderBy('cut_on')->value('id');
        if ($newer !== null) {
            $payment->forceFill(['superseded_by_statement_id' => $newer])->save();
        }
    }
}
