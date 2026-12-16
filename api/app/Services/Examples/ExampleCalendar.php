<?php

namespace App\Services\Examples;

use Carbon\CarbonImmutable;

/**
 * The days of the example: three days before the first pay, then four weeks from Thursday to
 * Wednesday, and the current week up to today. Week 0 is the short one before the first pay.
 */
final readonly class ExampleCalendar
{
    /** Thursday, as most of the paydays the method talks about. */
    public const PAYDAY = 4;

    /** Weeks that end with a payday and get closed. */
    public const CLOSED_WEEKS = 4;

    private const DAYS_BEFORE_FIRST_PAY = 3;

    private function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $firstPayday,
        public CarbonImmutable $today,
    ) {}

    /** The last payday is the one before today: a Thursday is still "Hoy cobras". */
    public static function endingOn(CarbonImmutable $today): self
    {
        $lastPayday = $today->subDay();
        while ($lastPayday->dayOfWeekIso !== self::PAYDAY) {
            $lastPayday = $lastPayday->subDay();
        }
        $first = $lastPayday->subWeeks(self::CLOSED_WEEKS - 1);

        return new self($first->subDays(self::DAYS_BEFORE_FIRST_PAY), $first, $today);
    }

    /** @return list<CarbonImmutable> */
    public function days(): array
    {
        $days = [];
        for ($day = $this->start; $day->lte($this->today); $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    public function week(CarbonImmutable $day): int
    {
        return $day->lt($this->firstPayday) ? 0 : intdiv($this->daysBetween($this->firstPayday, $day), 7) + 1;
    }

    /** Day of its week, counted from 0. */
    public function offset(CarbonImmutable $day): int
    {
        return $this->daysBetween($this->weekStart($this->week($day)), $day);
    }

    public function weekStart(int $week): CarbonImmutable
    {
        return $week === 0 ? $this->start : $this->firstPayday->addWeeks($week - 1);
    }

    /** A Thursday that is today is left for the person: the app says "Hoy cobras" and the week waits for its close. */
    public function isPayday(CarbonImmutable $day): bool
    {
        $week = $this->week($day);

        return $week > 0 && $week <= self::CLOSED_WEEKS && $this->offset($day) === 0;
    }

    private function daysBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) round($from->diffInDays($to, true));
    }
}
