<?php

namespace App\Services\Cards;

use App\Models\Account;
use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\EnvelopeEntry;
use App\Models\InstallmentPlan;
use App\Models\ScheduledPayment;
use App\Models\Transaction;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registers a card statement: its payment goes to the agenda, the bank charges are booked
 * on the cut date (RN-07), and each "meses sin intereses" installment it includes enters
 * the card envelope on that date (RN-05).
 */
final class CardStatementService
{
    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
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
                'interest_cents' => $data->interestCents,
                'interest_vat_cents' => $data->interestVatCents,
                'fees_cents' => $data->feesCents,
                'credit_limit_cents' => $data->creditLimitCents,
                'currency' => $card->currency,
            ]);

            ScheduledPayment::create([
                'ledger_id' => $card->ledger_id,
                'debt_id' => $card->id,
                'card_statement_id' => $statement->id,
                'name' => null,
                'due_on' => $data->dueOn,
                'amount_cents' => $data->noInterestPaymentCents,
                'currency' => $card->currency,
            ]);

            $cardAccount = Account::query()->withoutGlobalScopes()->findOrFail($card->account_id);
            if ($data->chargesCents() > 0) {
                $charges = $this->_transactions->record($this->_composer->cardCharges(
                    $cardAccount, $data->interestCents, $data->interestVatCents, $data->feesCents, $data->cutOn, (string) Str::uuid(),
                ));
                $statement->forceFill(['charges_transaction_id' => $charges->id])->save();
            }

            $this->billInstallments($card, $data->cutOn);

            return $statement;
        });
    }

    private function billInstallments(Debt $card, string $cutOn): void
    {
        $envelope = Envelope::query()->withoutGlobalScopes()->where('debt_id', $card->id)->firstOrFail();
        $plans = InstallmentPlan::query()->withoutGlobalScopes()
            ->where('debt_id', $card->id)
            ->whereColumn('billed_count', '<', 'months')
            ->whereIn('purchase_transaction_id', Transaction::query()->withoutGlobalScopes()
                ->select('id')->whereNull('voided_at')->whereDate('occurred_on', '<=', $cutOn))
            ->get();

        foreach ($plans as $plan) {
            // Tied to the purchase: if the purchase is voided, its installments stop counting (RN-18).
            EnvelopeEntry::create([
                'ledger_id' => $card->ledger_id,
                'envelope_id' => $envelope->id,
                'transaction_id' => $plan->purchase_transaction_id,
                'amount_cents' => $plan->nextInstallmentCents(),
                'entry_on' => $cutOn,
                'reason' => 'installment',
            ]);
            $plan->forceFill(['billed_count' => $plan->billed_count + 1])->save();
        }
    }
}
