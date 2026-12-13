<?php

namespace App\Services\Cards;

final readonly class StatementData
{
    public function __construct(
        public string $cutOn,
        public string $dueOn,
        public int $statementBalanceCents,
        public int $noInterestPaymentCents,
        public ?int $minimumPaymentCents = null,
        public int $interestCents = 0,
        public int $interestVatCents = 0,
        public int $feesCents = 0,
        public ?int $creditLimitCents = null,
        public ?int $plannedPaymentCents = null,
    ) {}

    /** What goes to the agenda: the owner's plan for this date or, by default, the payment that avoids interest. */
    public function agendaCents(): int
    {
        return $this->plannedPaymentCents ?? $this->noInterestPaymentCents;
    }

    public function chargesCents(): int
    {
        return $this->interestCents + $this->interestVatCents + $this->feesCents;
    }
}
