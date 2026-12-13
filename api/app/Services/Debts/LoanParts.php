<?php

namespace App\Services\Debts;

/**
 * How a loan payment splits, as its receipt says (RN-07).
 */
final readonly class LoanParts
{
    public function __construct(
        public int $interestCents = 0,
        public int $vatCents = 0,
        public int $insuranceCents = 0,
    ) {}

    public function costCents(): int
    {
        return $this->interestCents + $this->vatCents + $this->insuranceCents;
    }
}
