<?php

namespace App\Services\Plan;

use App\Enums\TransactionType;
use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Where a person started and where they are now (4.3): the first two closed weeks against the last
 * two, in money that was not planned and in interest. Each figure is per week, worked out by day,
 * because the first week is usually short: it starts the day of the Foto de hoy.
 */
final class Baseline
{
    /** How many closed weeks make each side of the comparison. */
    public const WEEKS = 2;

    /** Less money without a plan, by this much, is what the first three months aim at. */
    public const GOAL_PERCENT = -30;

    public function __construct(
        private readonly InterestPaid $_interest,
    ) {}

    /**
     * @return array{closed_weeks: int, weeks: int, goal_percent: int, start: array{unplanned_cents: int, interest_cents: int}|null, recent: array{unplanned_cents: int, interest_cents: int}|null, change_percent: int|null}
     */
    public function of(Ledger $ledger): array
    {
        $closed = $this->closed($ledger)->count();
        $start = $closed >= self::WEEKS ? $this->perWeek($ledger, $this->closed($ledger)->orderBy('started_on')->limit(self::WEEKS)->get(['id', 'snapshot'])) : null;
        // The comparison waits until both sides are made of different weeks.
        $recent = $closed >= 2 * self::WEEKS ? $this->perWeek($ledger, $this->closed($ledger)->orderByDesc('started_on')->limit(self::WEEKS)->get(['id', 'snapshot'])) : null;

        return [
            'closed_weeks' => $closed,
            'weeks' => self::WEEKS,
            'goal_percent' => self::GOAL_PERCENT,
            'start' => $start,
            'recent' => $recent,
            'change_percent' => $start !== null && $recent !== null && $start['unplanned_cents'] > 0
                ? (int) round(($recent['unplanned_cents'] - $start['unplanned_cents']) * 100 / $start['unplanned_cents'])
                : null,
        ];
    }

    /** @return Builder<Cycle> */
    private function closed(Ledger $ledger): Builder
    {
        return Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->closed()->where('ledger_id', $ledger->id);
    }

    /**
     * @param  Collection<int, Cycle>  $weeks
     * @return array{unplanned_cents: int, interest_cents: int}
     */
    private function perWeek(Ledger $ledger, Collection $weeks): array
    {
        $firstDay = $this->firstDay($ledger);
        $days = 0;
        $unplanned = 0;
        $interest = 0;
        foreach ($weeks as $week) {
            $from = max($week->snapshot['from'], $firstDay ?? $week->snapshot['from']);
            $to = $week->snapshot['to'];
            $days += (int) round(CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to), true)) + 1;
            $unplanned += (int) ($week->snapshot['unplanned_cents'] ?? 0);
            $interest += $this->_interest->between($ledger->id, $from, $to);
        }

        return [
            'unplanned_cents' => $days > 0 ? (int) round($unplanned * 7 / $days) : 0,
            'interest_cents' => $days > 0 ? (int) round($interest * 7 / $days) : 0,
        ];
    }

    /** The first day the app was in use: bank charges dated on a statement's cut do not count. */
    private function firstDay(Ledger $ledger): ?string
    {
        $first = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->valid()
            ->where('ledger_id', $ledger->id)
            ->where('type', '!=', TransactionType::CardCharges->value)
            ->min('occurred_on');

        return $first === null ? null : CarbonImmutable::parse($first)->toDateString();
    }
}
