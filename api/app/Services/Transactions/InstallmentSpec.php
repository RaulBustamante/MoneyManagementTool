<?php

namespace App\Services\Transactions;

final readonly class InstallmentSpec
{
    public function __construct(
        public int $debtId,
        public int $months,
        public int $totalCents,
        public int $monthlyCents,
        public string $currency,
        public ?string $description = null,
    ) {}
}
