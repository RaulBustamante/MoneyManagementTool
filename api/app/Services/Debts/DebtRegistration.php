<?php

namespace App\Services\Debts;

use App\Enums\DebtType;
use App\Enums\Recurrence;

/**
 * What someone knows about a debt when they add it: either it is already owed (balance) or the money
 * just arrived (received into an account, RN-04).
 */
final readonly class DebtRegistration
{
    /**
     * @param  list<array{description: string|null, total_cents: int, months: int, billed: int}>  $installmentPlans
     */
    public function __construct(
        public DebtType $type,
        public string $name,
        public int $balanceCents,
        public string $on,
        public ?string $creditor = null,
        public string $currency = 'MXN',
        public ?string $ordinaryRate = null,
        public ?string $cat = null,
        public ?int $originalCents = null,
        public bool $payrollDeducted = false,
        public ?int $receivedIntoAccountId = null,
        public ?int $installmentCents = null,
        public ?string $nextDueOn = null,
        public ?Recurrence $recurrence = null,
        public ?int $installmentNumber = null,
        public ?int $installmentTotal = null,
        public array $installmentPlans = [],
    ) {}
}
