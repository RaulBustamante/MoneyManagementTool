<?php

namespace App\Services\Cycles;

use App\Models\Cycle;

/**
 * A week that ended when the next deposit was registered and is still waiting for its close.
 */
final readonly class EndedWeek
{
    public function __construct(
        public ?Cycle $cycle, // null for the days before the first registered deposit
        public string $from,
        public string $to,
        public int $isoYear,
        public int $isoWeek,
        public ?int $leftoverCents,
    ) {}

    /** @return array{iso_week: int, iso_year: int, from: string, to: string, is_first: bool} */
    public function toArray(): array
    {
        return [
            'iso_week' => $this->isoWeek,
            'iso_year' => $this->isoYear,
            'from' => $this->from,
            'to' => $this->to,
            'is_first' => $this->cycle === null,
        ];
    }
}
