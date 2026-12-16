<?php

namespace App\Services\Wealth;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Statements\IncomeStatement;
use Carbon\CarbonImmutable;

/**
 * What goes into a retirement account with a tax deduction (INV-07, level 5): a PPR or Afore
 * contributions that stay until 65. The cap is the lesser of 10 % of the income and five annual UMA
 * (art. 151, V, LISR). A new value or an adjustment is not a contribution.
 */
final class RetirementContributions
{
    public const MONTHS_IN_A_ROW = 3;

    private const INCOME_SHARE = 10;

    private const UMA_TIMES = 5;

    private const NOT_PUT = [TransactionType::Valuation, TransactionType::FxRevaluation, TransactionType::OpeningBalance, TransactionType::Adjustment];

    public function __construct(
        private readonly IncomeStatement $_statement,
    ) {}

    /**
     * @return array{year: int, deductible_cents: int, income_cents: int, cap_cents: int, uma_cap_cents: int, left_cents: int, months: int}
     */
    public function summary(int $ledgerId, CarbonImmutable $today): array
    {
        $from = $today->startOfYear()->toDateString();
        $put = array_sum($this->byMonth($ledgerId, $from, $today->toDateString()));
        $income = max($this->_statement->totals($ledgerId, $from, $today->toDateString())['income_cents'], 0);
        $umaCap = (int) config('solvencia.uma_annual_cents') * self::UMA_TIMES;
        $cap = min(intdiv($income * self::INCOME_SHARE, 100), $umaCap);

        return [
            'year' => $today->year,
            'deductible_cents' => $put,
            'income_cents' => $income,
            'cap_cents' => $cap,
            'uma_cap_cents' => $umaCap,
            'left_cents' => max($cap - $put, 0),
            'months' => $this->monthsInARow($ledgerId, $today),
        ];
    }

    /**
     * Months in a row with a deductible contribution, counting back from this month or, while this one
     * has none yet, from the last one.
     */
    public function monthsInARow(int $ledgerId, CarbonImmutable $today): int
    {
        $start = $today->startOfMonth()->subMonths(self::MONTHS_IN_A_ROW);
        $months = $this->byMonth($ledgerId, $start->toDateString(), $today->toDateString());
        $month = $today->startOfMonth();
        if (($months[$month->format('Y-m')] ?? 0) <= 0) {
            $month = $month->subMonth();
        }
        $count = 0;
        while ($count < self::MONTHS_IN_A_ROW && ($months[$month->format('Y-m')] ?? 0) > 0) {
            $count++;
            $month = $month->subMonth();
        }

        return $count;
    }

    /** @return array<string, int> cents by month "YYYY-MM" */
    private function byMonth(int $ledgerId, string $from, string $to): array
    {
        $rows = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('accounts as a', 'a.id', '=', 'postings.account_id')
            ->where('postings.ledger_id', $ledgerId)
            ->where('a.type', AccountType::Retirement->value)
            ->where('a.deductible', true)
            ->whereNull('t.voided_at')
            ->whereNotIn('t.type', array_map(fn (TransactionType $type): string => $type->value, self::NOT_PUT))
            ->whereBetween('t.occurred_on', [$from, $to.' 23:59:59'])
            ->where('postings.amount_mxn_cents', '>', 0)
            ->get(['postings.amount_mxn_cents', 't.occurred_on']);

        $months = [];
        foreach ($rows as $row) {
            $month = substr((string) $row->occurred_on, 0, 7);
            $months[$month] = ($months[$month] ?? 0) + (int) $row->amount_mxn_cents;
        }

        return $months;
    }
}
