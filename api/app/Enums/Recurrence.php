<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum Recurrence: string
{
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case Monthly = 'monthly';
    case Bimonthly = 'bimonthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    /** Date of the n-th occurrence after the anchor; month-based rules clamp to the last day of short months. */
    public function dateAt(CarbonImmutable $anchor, int $n): CarbonImmutable
    {
        return match ($this) {
            self::Weekly => $anchor->addWeeks($n),
            self::Biweekly => $anchor->addWeeks(2 * $n),
            self::Monthly => $anchor->addMonthsNoOverflow($n),
            self::Bimonthly => $anchor->addMonthsNoOverflow(2 * $n),
            self::Quarterly => $anchor->addMonthsNoOverflow(3 * $n),
            self::Yearly => $anchor->addYearsNoOverflow($n),
        };
    }

    /** What one day has to carry of a payment that repeats (RN-16). */
    public function perDay(int $cents): string
    {
        [$times, $days] = match ($this) {
            self::Weekly => ['1', '7'],
            self::Biweekly => ['1', '14'],
            self::Monthly => ['12', '365'],
            self::Bimonthly => ['6', '365'],
            self::Quarterly => ['4', '365'],
            self::Yearly => ['1', '365'],
        };

        return bcdiv(bcmul((string) $cents, $times), $days, 10);
    }

    /** Days an installment covers, to estimate its interest. */
    public function days(): int
    {
        return match ($this) {
            self::Weekly => 7,
            self::Biweekly => 14,
            self::Monthly => 30,
            self::Bimonthly => 60,
            self::Quarterly => 90,
            self::Yearly => 360,
        };
    }
}
