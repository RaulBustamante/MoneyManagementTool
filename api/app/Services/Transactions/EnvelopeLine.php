<?php

namespace App\Services\Transactions;

final readonly class EnvelopeLine
{
    public function __construct(
        public int $envelopeId,
        public int $amountCents,
        public ?string $entryOn,
        public string $reason,
        public ?string $consumesThrough = null,
    ) {}
}
