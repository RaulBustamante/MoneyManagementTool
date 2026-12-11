<?php

namespace App\Services\Transactions;

use App\Support\Money;

final readonly class PostingLine
{
    public function __construct(
        public ?int $accountId,
        public ?int $categoryId,
        public int $amountCents,
        public string $currency = Money::BASE_CURRENCY,
        public string $fxRate = '1',
        public ?string $fxDate = null,
        public ?string $fxSource = null,
        public ?int $amountMxnCents = null,
    ) {}

    public function mxnCents(): int
    {
        return $this->amountMxnCents ?? Money::convert($this->amountCents, $this->fxRate);
    }
}
