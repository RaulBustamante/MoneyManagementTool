<?php

namespace App\Services\Statements;

use App\Models\Category;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Carbon\CarbonImmutable;

/**
 * How much of the business's one-off investments its running result has already paid back, and how
 * many months it needs at the pace of the last ones (NEG-05).
 */
final class OneOffRecovery
{
    /** Months whose average sets the pace. */
    private const PACE_MONTHS = 3;

    public function __construct(
        private readonly IncomeStatement $_income,
    ) {}

    /** @return array{since: string, invested_cents: int, recovered_cents: int, percent: int, months_left: int|null}|null */
    public function of(int $ledgerId, CarbonImmutable $today): ?array
    {
        $first = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.ledger_id', $ledgerId)->whereNull('t.voided_at')
            ->whereIn('postings.category_id', Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')
                ->where('ledger_id', $ledgerId)->where('one_off', true))
            ->min('t.occurred_on');
        if ($first === null) {
            return null;
        }

        $start = CarbonImmutable::parse(substr((string) $first, 0, 10))->startOfMonth();
        $totals = $this->_income->totals($ledgerId, $start->toDateString(), $today->toDateString());
        $invested = $totals['one_off_cents'];
        if ($invested <= 0) {
            return null;
        }
        $recovered = min(max($totals['operating_cents'], 0), $invested);

        return [
            'since' => $start->format('Y-m'),
            'invested_cents' => $invested,
            'recovered_cents' => $recovered,
            'percent' => (int) floor($recovered * 100 / $invested),
            'months_left' => $recovered >= $invested ? 0 : $this->monthsLeft($ledgerId, $start, $today, $invested - $recovered),
        ];
    }

    /** Null while there is no whole month to take the pace from, or while the business is not making money. */
    private function monthsLeft(int $ledgerId, CarbonImmutable $start, CarbonImmutable $today, int $missing): ?int
    {
        $to = $today->startOfMonth()->subDay();
        $from = $today->startOfMonth()->subMonthsNoOverflow(self::PACE_MONTHS);
        if ($from->lt($start)) {
            $from = $start;
        }
        if ($to->lt($from)) {
            return null;
        }
        $months = (int) $from->diffInMonths($to->addDay());
        $pace = intdiv($this->_income->totals($ledgerId, $from->toDateString(), $to->toDateString())['operating_cents'], max($months, 1));

        return $pace > 0 ? (int) ceil($missing / $pace) : null;
    }
}
