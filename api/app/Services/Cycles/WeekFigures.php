<?php

namespace App\Services\Cycles;

/**
 * What a week's movements add up to (CIE-02).
 */
final readonly class WeekFigures
{
    public function __construct(
        public int $spentCents = 0,
        public int $unplannedCents = 0,
        public int $debtPaidCents = 0,
    ) {}

    public function minus(self $other): self
    {
        return new self(
            $this->spentCents - $other->spentCents,
            $this->unplannedCents - $other->unplannedCents,
            $this->debtPaidCents - $other->debtPaidCents,
        );
    }

    /** @return array{spent_cents: int, unplanned_cents: int, debt_paid_cents: int} */
    public function toArray(): array
    {
        return [
            'spent_cents' => $this->spentCents,
            'unplanned_cents' => $this->unplannedCents,
            'debt_paid_cents' => $this->debtPaidCents,
        ];
    }
}
