<?php

namespace App\Services\Agenda;

use App\Enums\Recurrence;

final readonly class ScheduleData
{
    public function __construct(
        public string $dueOn,
        public int $amountCents,
        public ?string $name = null,
        public ?int $debtId = null,
        public ?int $categoryId = null,
        public string $currency = 'MXN',
        public bool $essential = false,
        public bool $payrollDeducted = false,
        public ?Recurrence $recurrence = null,
        public int $firstSequence = 1,
        public ?int $sequenceTotal = null,
    ) {}
}
