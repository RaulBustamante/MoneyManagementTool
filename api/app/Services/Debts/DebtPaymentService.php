<?php

namespace App\Services\Debts;

use App\Enums\ScheduledPaymentStatus;
use App\Models\Account;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\Ledger;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Balances\AccountBalanceService;
use App\Services\Cards\CardReserveCalculator;
use App\Services\Cycles\PayCycleService;
use App\Services\Rules\EnvelopeService;
use App\Services\Transactions\EnvelopeLine;
use App\Services\Transactions\InvalidTransaction;
use App\Services\Transactions\PaymentLine;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Paying a debt (COM-06). The money first covers what was already reserved for it until the next payday
 * (its commitments or the card reserve) and only the excess comes out of the envelope the owner picks,
 * so a payment never frees or takes the same peso twice (RN-01).
 */
final class DebtPaymentService
{
    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
        private readonly AccountBalanceService $_balances,
        private readonly CardReserveCalculator $_cards,
        private readonly PayCycleService $_cycles,
        private readonly EnvelopeService $_envelopes,
        private readonly InterestEstimator $_interest,
    ) {}

    public function pay(Ledger $ledger, Debt $debt, Account $from, int $cents, string $on, CarbonImmutable $today, string $clientUuid, ?ScheduledPayment $payment = null, ?Envelope $envelope = null, ?LoanParts $parts = null): Transaction
    {
        $replay = $this->_transactions->replayOf($ledger->id, $clientUuid, $on, $from->id, -$cents);
        if ($replay !== null) {
            return $replay;
        }

        $liability = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($debt->account_id);
        $horizon = max($this->_cycles->window($ledger, $today)->nextPayday ?? $today->toDateString(), $today->toDateString());

        if ($debt->isCreditCard()) {
            $draft = $this->_composer->cardPayment($from, $liability, $cents, $on, $payment, $clientUuid);
            $reserved = 0;
            foreach ($this->_cards->forLedger($ledger->id, $horizon, $today->toDateString()) as $line) {
                $reserved = $line->debtId === $debt->id ? $line->reserveCents() : $reserved;
            }
            $draw = $this->draw($envelope, $debt, $cents - min($cents, $reserved), $on);

            return $this->_transactions->record($draft->settling($draft->paymentLines, [...$draft->envelopeLines, ...$draw]));
        }

        $commitments = $payment !== null ? [$this->ownCommitment($payment, $debt)] : $this->openCommitments($debt, $horizon);
        $parts ??= $this->estimateParts($debt, $liability, $cents, $commitments[0] ?? null);
        if ($parts->costCents() > $cents) {
            throw new InvalidTransaction('Interest, VAT and insurance cannot exceed the payment.');
        }
        $draft = $this->_composer->loanPayment(
            $from, $liability, $cents - $parts->costCents(), $parts->interestCents, $parts->vatCents, $parts->insuranceCents, $on, null, $clientUuid,
        );

        $lines = [];
        $covered = 0;
        $left = $cents;
        foreach ($commitments as $commitment) {
            $part = min($left, $commitment->remainingCents());
            if ($part <= 0) {
                continue;
            }
            $lines[] = new PaymentLine($commitment->id, $part);
            $left -= $part;
            $covered += $commitment->due_on->toDateString() <= $horizon ? $part : 0;
        }

        return $this->_transactions->record($draft->settling($lines, $this->draw($envelope, $debt, $cents - $covered, $on)));
    }

    /**
     * Without a receipt, the split is estimated from the rate; without a rate, everything lowers the
     * balance and the debt stays marked as an estimate.
     */
    private function estimateParts(Debt $debt, Account $liability, int $cents, ?ScheduledPayment $commitment): LoanParts
    {
        if ($debt->ordinary_rate === null || $commitment === null) {
            return new LoanParts;
        }

        $estimate = $this->_interest->withinInstallment(
            $this->_balances->naturalCents($liability), (string) $debt->ordinary_rate,
            $commitment->recurrence?->days() ?? 30, $cents,
        );

        return new LoanParts($estimate->interestCents, $estimate->vatCents);
    }

    /** @return list<EnvelopeLine> */
    private function draw(?Envelope $envelope, Debt $debt, int $cents, string $on): array
    {
        if ($envelope === null || $cents <= 0) {
            return [];
        }
        if (! $envelope->type->isManual() || $envelope->currency !== Money::BASE_CURRENCY || $debt->currency !== Money::BASE_CURRENCY) {
            throw new InvalidTransaction('Only MXN envelopes fed by hand can pay an MXN debt.');
        }
        $amount = min($cents, $this->_envelopes->balance($envelope));

        return $amount > 0 ? [new EnvelopeLine($envelope->id, -$amount, $on, 'spend')] : [];
    }

    private function ownCommitment(ScheduledPayment $payment, Debt $debt): ScheduledPayment
    {
        if ($payment->debt_id !== $debt->id) {
            throw new InvalidTransaction('That commitment does not belong to what is being paid.');
        }

        return $payment;
    }

    /** @return list<ScheduledPayment> */
    private function openCommitments(Debt $debt, string $horizon): array
    {
        return ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $debt->id)
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->where('payroll_deducted', false)
            ->whereDate('due_on', '<=', $horizon)
            ->orderBy('due_on')->orderBy('id')
            ->get()->all();
    }
}
