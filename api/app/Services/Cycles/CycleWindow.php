<?php

namespace App\Services\Cycles;

final readonly class CycleWindow
{
    public function __construct(
        public string $startedOn,
        public ?string $nextPayday,
        public bool $isPaydayToday,
        public bool $isPayOverdue,
        public ?int $cycleId,
        public ?int $isoYear,
        public ?int $isoWeek,
    ) {}

    /** RN-20: a cycle is named after the ISO week of its last day. */
    public function name(): ?string
    {
        return $this->isoWeek === null ? null : "Semana {$this->isoWeek}";
    }
}
