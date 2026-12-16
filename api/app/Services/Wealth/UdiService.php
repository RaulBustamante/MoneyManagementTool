<?php

namespace App\Services\Wealth;

use App\Models\UdiValue;
use App\Services\Fx\OfficialFxClient;
use Carbon\CarbonImmutable;

/**
 * Keeps the UDI of each day, the unit that follows inflation in Mexico. With it, what an investment
 * earned can be told after inflation (INV-01).
 */
final class UdiService
{
    /** Where the history starts when there is none yet: enough for the accounts a person has today. */
    public const FIRST_DAY = '2018-01-01';

    /** The source answers a span of days at a time. */
    private const DAYS_PER_CALL = 366;

    private const DAYS_BACK = 7;

    public function __construct(
        private readonly OfficialFxClient $_client,
    ) {}

    /** @return int how many days were kept */
    public function refresh(CarbonImmutable $today, ?CarbonImmutable $since = null): int
    {
        $last = UdiValue::query()->max('value_on');
        // From the last value kept, or a week back if it is newer: a value can be corrected.
        $from = $since ?? ($last === null ? CarbonImmutable::parse(self::FIRST_DAY) : CarbonImmutable::parse((string) $last)->min($today->subDays(self::DAYS_BACK)));
        $kept = 0;
        while ($from->lessThanOrEqualTo($today)) {
            $to = $from->addDays(self::DAYS_PER_CALL - 1)->min($today);
            foreach ($this->_client->udiBetween($from, $to) as $value) {
                UdiValue::query()->updateOrCreate(['value_on' => $value['on']], ['value' => $value['rate']]);
                $kept++;
            }
            $from = $to->addDay();
        }

        return $kept;
    }

    /**
     * The values from a day on, to look many days up at once.
     *
     * @return array<string, string> value by day
     */
    public function since(string $day): array
    {
        $first = UdiValue::query()->where('value_on', '<=', $day)->max('value_on') ?? $day;

        return UdiValue::query()->where('value_on', '>=', substr((string) $first, 0, 10))->orderBy('value_on')
            ->get(['value_on', 'value'])
            ->mapWithKeys(fn (UdiValue $udi): array => [$udi->value_on->toDateString() => (string) $udi->value])
            ->all();
    }

    /**
     * The value in force on a day: its own or the last one before it.
     *
     * @param  array<string, string>  $values  of since(), oldest first
     */
    public static function on(array $values, string $day): ?string
    {
        if (isset($values[$day])) {
            return $values[$day];
        }
        $found = null;
        foreach ($values as $on => $value) {
            if ($on > $day) {
                break;
            }
            $found = $value;
        }

        return $found;
    }
}
