<?php

namespace App\Services\Transactions;

use App\Models\Account;
use App\Models\ScheduledPayment;

/**
 * A payroll loan installment taken from the pay before it reaches the account (RN-06).
 * interestCents already includes its VAT.
 */
final readonly class PayrollDeduction
{
    public function __construct(
        public Account $loan,
        public int $capitalCents,
        public int $interestCents,
        public ?ScheduledPayment $payment = null,
    ) {}

    public function totalCents(): int
    {
        return $this->capitalCents + $this->interestCents;
    }
}
