<?php

namespace App\Services\Cards;

final readonly class CardReserveLine
{
    public function __construct(
        public int $debtId,
        public int $accountId,
        public string $currency,
        public int $pendingStatementCents,
        public int $envelopePreCutCents,
        public int $envelopePostCutCents,
        public ?string $lastCutOn,
    ) {}

    /**
     * max(statement payment due, envelope before the cut) + envelope after the cut (RN-02, D-19):
     * never a payment plus the purchases it already includes.
     */
    public function reserveCents(): int
    {
        return max($this->pendingStatementCents, $this->envelopePreCutCents) + $this->envelopePostCutCents;
    }
}
