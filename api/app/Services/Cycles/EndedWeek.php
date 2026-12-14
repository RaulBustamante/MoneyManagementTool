<?php

namespace App\Services\Cycles;

use App\Models\Cycle;
use Carbon\CarbonImmutable;

/**
 * A week that ended when the next deposit was registered and is still waiting for its close.
 */
final readonly class EndedWeek
{
    /**
     * @param  array<int, int>|null  $caps  caps by category on the day it ended; null if they were not kept
     */
    public function __construct(
        public ?Cycle $cycle, // null for the days before the first registered deposit
        public string $from,
        public string $to,
        public int $isoYear,
        public int $isoWeek,
        public ?int $leftoverCents,
        public ?array $caps,
    ) {}

    /** The day that ended it: what is due then still belongs to this week (RN-09). */
    public function payday(): string
    {
        return CarbonImmutable::parse($this->to)->addDay()->toDateString();
    }

    /** First due date of this week. What was due on its own first day belonged to the week before. */
    public function dueFrom(): string
    {
        return $this->cycle === null ? $this->from : CarbonImmutable::parse($this->from)->addDay()->toDateString();
    }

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
