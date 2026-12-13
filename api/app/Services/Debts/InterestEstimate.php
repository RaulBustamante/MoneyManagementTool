<?php

namespace App\Services\Debts;

final readonly class InterestEstimate
{
    public function __construct(
        public int $interestCents,
        public int $vatCents,
    ) {}

    public function totalCents(): int
    {
        return $this->interestCents + $this->vatCents;
    }
}
