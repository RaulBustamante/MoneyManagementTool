<?php

namespace App\Services\Statements;

use Carbon\CarbonImmutable;

/**
 * A calendar month in the person's time zone. The current one runs up to today, so its figures are
 * the ones the month has so far.
 */
final readonly class MonthRange
{
    private function __construct(
        public string $month,
        public string $from,
        public string $to,
        public bool $isCurrent,
    ) {}

    /** @param  string|null  $month  "YYYY-MM"; null is the current month */
    public static function of(?string $month, CarbonImmutable $today): self
    {
        $start = $month === null ? $today->startOfMonth() : CarbonImmutable::createFromFormat('!Y-m', $month, $today->timezone)->startOfMonth();
        if ($start->gt($today)) {
            throw new \DomainException('That month has not started yet.');
        }
        $isCurrent = $start->format('Y-m') === $today->format('Y-m');

        return new self($start->format('Y-m'), $start->toDateString(), ($isCurrent ? $today : $start->endOfMonth())->toDateString(), $isCurrent);
    }

    /** "YYYY-MM" of the month before. */
    public function previousMonth(): string
    {
        return CarbonImmutable::parse($this->from)->subMonthNoOverflow()->format('Y-m');
    }

    /** "YYYY-MM" a number of months back. */
    public function monthsBack(int $months): string
    {
        return CarbonImmutable::parse($this->from)->subMonthsNoOverflow($months)->format('Y-m');
    }
}
