<?php

namespace App\Services\Plan;

use App\Models\Cycle;
use App\Models\Debt;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Audit\AuditLogger;
use App\Services\Debts\ExpensiveDebt;
use App\Services\Wealth\BusinessWithRules;
use App\Services\Wealth\PassiveIncome;
use App\Services\Wealth\RetirementContributions;
use App\Services\Wealth\WealthGoals;
use Carbon\CarbonImmutable;

/**
 * Which of the eight levels a person is on (NIV-01). Every level comes out of the data; nobody marks
 * them by hand. One that was reached does not go down: if what it asked for is lost, getting it back
 * becomes the priority (RN-15). Levels 5 to 8 are only measured from level 4 on (Fase 3).
 */
final class LevelService
{
    public const PHOTO_AND_CONTROL = 1;

    public const FIRST_RESERVE = 2;

    public const NO_EXPENSIVE_DEBT = 3;

    public const FULL_RESERVE = 4;

    public const TAX_ADVANTAGE = 5;

    public const BUSINESS_WITH_RULES = 6;

    public const WEALTH = 7;

    public const POSITIVE_DEBT = 8;

    private const CROSSING_PERCENT = 100;

    private const CLOSES_IN_A_ROW = 4;

    private const FIRST_RESERVE_DAYS = 30;

    private const FULL_RESERVE_DAYS = 90;

    public function __construct(
        private readonly ExpensiveDebt $_debt,
        private readonly AuditLogger $_audit,
        private readonly RetirementContributions $_retirement,
        private readonly BusinessWithRules $_business,
        private readonly WealthGoals $_goals,
        private readonly PassiveIncome $_passive,
    ) {}

    /**
     * @param  array<string, mixed>  $indicators  of IndicatorService
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return array{current: int, reached_on: string|null, closes: int, closes_goal: int, reserve_goal_cents: int|null, expensive: array{cents: int, items: list<array{id: int, cents: int}>, unknown: list<int>}, recover: int|null, top: bool, future: array<string, mixed>|null}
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
        $future = $current >= self::FULL_RESERVE || $met[self::FULL_RESERVE]
            ? $this->future($ledger, $indicators, $balances, $met[self::NO_EXPENSIVE_DEBT], $today)
            : null;
        $met += $future['met'] ?? [];
        while ($current < self::POSITIVE_DEBT && ($met[$current] ?? false)) {
            $current++;
        }
        if ($current > $ledger->level) {
            $this->reach($ledger, $current, $today);
        }

        // A week below zero is enough to ask for the first level again; its four closes are not. A wealth
        // goal is reached to be spent on what it was for, so level 7 is never asked for again.
        $holds = array_replace($met, [self::PHOTO_AND_CONTROL => ! $closes['last_was_short'], self::WEALTH => true]);
        $lost = array_filter(array_keys($holds), fn (int $level): bool => $level < $current && ! $holds[$level]);

        return [
            'current' => $current,
            'reached_on' => $ledger->level_reached_on?->toDateString(),
            'closes' => min($closes['count'], self::CLOSES_IN_A_ROW),
            'closes_goal' => self::CLOSES_IN_A_ROW,
            'reserve_goal_cents' => $this->reserveGoal($current, $lost, $indicators),
            'expensive' => $debt,
            'recover' => $lost === [] ? null : min($lost),
            'top' => $current === self::POSITIVE_DEBT && ($met[self::POSITIVE_DEBT] ?? false),
            'future' => $future === null ? null : array_diff_key($future, ['met' => true]),
        ];
    }

    /**
     * What levels 5 to 8 ask for (docs/METODO.md). A person without a business skips level 6: it does
     * not apply to them. For level 8, every loan that is owed has to be productive and the cards cannot
     * carry expensive debt.
     *
     * @param  array<string, mixed>  $indicators
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return array{met: array<int, bool>, retirement_months: int, business_months: int|null, goal: array{name: string, saved_cents: int, target_cents: int}|null, crossing_percent: int|null, unproductive: int}
     */
    private function future(Ledger $ledger, array $indicators, array $balances, bool $noExpensiveDebt, CarbonImmutable $today): array
    {
        $retirement = $this->_retirement->monthsInARow($ledger->id, $today);
        $business = $this->_business->monthsInARow((int) $ledger->user_id, $today);
        $goals = $this->_goals->forLedger($ledger->id, $balances, $today);
        usort($goals, fn (array $a, array $b): int => $b['percent'] <=> $a['percent']);
        $crossing = $this->_passive->summary($ledger->id, (int) ($indicators['essential_daily_cents'] ?? 0), $today)['crossing_percent'];
        $unproductive = Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->where('productive', false)->get(['id', 'account_id', 'type'])
            ->filter(fn (Debt $debt): bool => ! $debt->isCreditCard() && ($balances[$debt->account_id]['cents'] ?? 0) < 0)
            ->count();

        return [
            'met' => [
                self::TAX_ADVANTAGE => $retirement >= RetirementContributions::MONTHS_IN_A_ROW,
                self::BUSINESS_WITH_RULES => $business === null || $business >= BusinessWithRules::MONTHS_IN_A_ROW,
                self::WEALTH => $noExpensiveDebt && ($goals[0]['reached'] ?? false),
                self::POSITIVE_DEBT => $noExpensiveDebt && $unproductive === 0 && $crossing !== null && $crossing >= self::CROSSING_PERCENT,
            ],
            'retirement_months' => $retirement,
            'business_months' => $business,
            'goal' => $goals === [] ? null : ['name' => $goals[0]['name'], 'saved_cents' => $goals[0]['saved_cents'], 'target_cents' => $goals[0]['target_cents']],
            'crossing_percent' => $crossing,
            'unproductive' => $unproductive,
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
