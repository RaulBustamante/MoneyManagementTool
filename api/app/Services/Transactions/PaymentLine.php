<?php

namespace App\Services\Transactions;

final readonly class PaymentLine
{
    public function __construct(
        public int $scheduledPaymentId,
        public int $amountCents,
    ) {}
}
