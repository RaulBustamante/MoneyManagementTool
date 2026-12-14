<?php

namespace App\Services\Plan;

use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Audit\AuditLogger;
use App\Services\Debts\ExpensiveDebt;
use Carbon\CarbonImmutable;

/**
 * Which of the eight levels a person is on (NIV-01). Levels 1 to 4 come out of the data; nobody marks
 * them by hand. One that was reached does not go down: if what it asked for is lost, getting it back
 * becomes the priority (RN-15).
 */
final class LevelService
{
    public const PHOTO_AND_CONTROL = 1;

    public const FIRST_RESERVE = 2;

    public const NO_EXPENSIVE_DEBT = 3;

    public const FULL_RESERVE = 4;

    private const CLOSES_IN_A_ROW = 4;

    private const FIRST_RESERVE_DAYS = 30;

    private const FULL_RESERVE_DAYS = 90;

    public function __construct(
        private readonly ExpensiveDebt $_debt,
        private readonly AuditLogger $_audit,
    ) {}

    /**
     * @param  array<string, mixed>  $indicators  of IndicatorService
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return array{current: int, reached_on: string|null, closes: int, closes_goal: int, reserve_goal_cents: int|null, expensive: array{cents: int, items: list<array{id: int, cents: int}>, unknown: list<int>}, recover: int|null}
     */
    public function evaluate(Ledger $ledger, array $indicators, array $balances, CarbonImmutable $today): array
    {
        $closes = $this->closesInARow($ledger->id);
        $debt = $this->_debt->forLedger($ledger->id, $balances, $today);
        $days = $indicators['backup_days'] ?? 0;
        $met = [
            self::PHOTO_AND_CONTROL => $ledger->setup_completed_at !== null && $closes['count'] >= self::CLOSES_IN_A_ROW,
            self::FIRST_RESERVE => $days >= self::FIRST_RESERVE_DAYS,
            self::NO_EXPENSIVE_DEBT => $debt['cents'] === 0 && $debt['unknown'] === [],
            self::FULL_RESERVE => $days >= self::FULL_RESERVE_DAYS,
        ];

        $current = max((int) $ledger->level, self::PHOTO_AND_CONTROL);
        while ($met[$current] ?? false) {
            $current++;
        }
        if ($current > $ledger->level) {
            $this->reach($ledger, $current, $today);
        }

        // A week below zero is enough to ask for the first level again; its four closes are not.
        $holds = array_replace($met, [self::PHOTO_AND_CONTROL => ! $closes['last_was_short']]);
        $lost = array_filter(array_keys($holds), fn (int $level): bool => $level < $current && ! $holds[$level]);

        return [
            'current' => $current,
            'reached_on' => $ledger->level_reached_on?->toDateString(),
            'closes' => min($closes['count'], self::CLOSES_IN_A_ROW),
            'closes_goal' => self::CLOSES_IN_A_ROW,
            'reserve_goal_cents' => $this->reserveGoal($current, $lost, $indicators),
            'expensive' => $debt,
            'recover' => $lost === [] ? null : min($lost),
        ];
    }

    /**
     * Closes of consecutive weeks that did not end short, counting back from the last one.
     *
     * @return array{count: int, last_was_short: bool}
     */
    private function closesInARow(int $ledgerId): array
    {
        $weeks = Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->closed()
            ->where('ledger_id', $ledgerId)->orderByDesc('started_on')->limit(self::CLOSES_IN_A_ROW)
            ->get(['id', 'started_on', 'snapshot']);
        $count = 0;
        $next = null;
        foreach ($weeks as $week) {
            $left = $week->snapshot['leftover_cents'];
            $endsWhereNextStarts = $next === null || CarbonImmutable::parse($week->snapshot['to'])->addDay()->toDateString() === $next;
            if ($left === null || $left < 0 || ! $endsWhereNextStarts) {
                break;
            }
            $count++;
            $next = $week->started_on->toDateString();
        }

        return ['count' => $count, 'last_was_short' => ($weeks->first()?->snapshot['leftover_cents'] ?? 0) < 0];
    }

    /**
     * How much the reserve has to hold: for the level one is on or, first, for the one that was lost.
     *
     * @param  list<int>  $lost
     * @param  array<string, mixed>  $indicators
     */
    private function reserveGoal(int $current, array $lost, array $indicators): ?int
    {
        $days = match (true) {
            $current === self::FIRST_RESERVE || in_array(self::FIRST_RESERVE, $lost, true) => self::FIRST_RESERVE_DAYS,
            $current >= self::FULL_RESERVE => self::FULL_RESERVE_DAYS,
            default => null,
        };

        return $days === null || $indicators['backup_days'] === null ? null : $indicators['essential_daily_cents'] * $days;
    }

    private function reach(Ledger $ledger, int $level, CarbonImmutable $today): void
    {
        // Two devices can notice at once: only the first one records it.
        $isFirst = Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereKey($ledger->id)->where('level', '<', $level)
            ->update(['level' => $level, 'level_reached_on' => $today->toDateString()]) > 0;
        $ledger->refresh();
        if ($isFirst) {
            $this->_audit->record($ledger, 'level_reached', ['level' => $level]);
        }
    }
}
