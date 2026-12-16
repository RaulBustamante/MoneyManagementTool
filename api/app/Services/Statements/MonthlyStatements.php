<?php

namespace App\Services\Statements;

use App\Enums\TransactionType;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Plan\InterestPaid;
use App\Services\Plan\SavingsRate;
use Carbon\CarbonImmutable;

/**
 * A month seen as a finance director would (EST-01 to EST-03, NIV-04, LIB-05): what the ledger is worth
 * at its end, what came in and went out, how the money at hand moved, how it compares with the month
 * before and how the last months went.
 */
final class MonthlyStatements
{
    /** Months of the history, the one asked for included. */
    public const HISTORY_MONTHS = 6;

    public function __construct(
        private readonly BalanceSheet $_balance,
        private readonly IncomeStatement $_income,
        private readonly CashFlow $_cash,
        private readonly SavingsRate $_savings,
        private readonly InterestPaid $_interest,
        private readonly OneOffRecovery $_recovery,
    ) {}

    /** @return array<string, mixed> */
    public function build(Ledger $ledger, ?string $month, CarbonImmutable $today): array
    {
        $range = MonthRange::of($month, $today);
        $first = $this->firstMonth($ledger->id);
        $history = [];
        if ($first !== null) {
            for ($back = self::HISTORY_MONTHS - 1; $back >= 0; $back--) {
                $asked = $range->monthsBack($back);
                if ($asked >= $first) {
                    $history[] = $this->summary($ledger, MonthRange::of($asked, $today));
                }
            }
        }
        $previous = count($history) >= 2 ? $history[count($history) - 2] : null;

        return [
            'month' => $range->month,
            'from' => $range->from,
            'to' => $range->to,
            'is_current' => $range->isCurrent,
            'first_month' => $first,
            'balance' => $this->_balance->on($ledger, $range->to),
            'income_statement' => $this->_income->between($ledger->id, $range->from, $range->to),
            'cash_flow' => $this->_cash->between($ledger->id, $range->from, $range->to),
            'previous' => $previous,
            'history' => $history,
            'recovery' => $ledger->isPersonal() ? null : $this->_recovery->of($ledger->id, $today),
        ];
    }

    /** @return array<string, mixed> */
    private function summary(Ledger $ledger, MonthRange $range): array
    {
        $totals = $this->_income->totals($ledger->id, $range->from, $range->to);
        $sheet = $this->_balance->of($ledger->id, $range->to);

        return [
            'month' => $range->month,
            ...$totals,
            'unplanned_percent' => $totals['spent_cents'] > 0 ? (int) round($totals['unplanned_cents'] * 100 / $totals['spent_cents']) : null,
            'savings_percent' => $ledger->isPersonal() ? $this->_savings->between($ledger->id, $range->from, $range->to) : null,
            'interest_cents' => $this->_interest->between($ledger->id, $range->from, $range->to),
            'debt_cents' => $sheet['liabilities_cents'],
            'net_worth_cents' => $sheet['net_worth_cents'],
        ];
    }

    /** The month of the first movement; bank charges dated on an older cut do not count. */
    private function firstMonth(int $ledgerId): ?string
    {
        $first = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->valid()
            ->where('ledger_id', $ledgerId)->where('type', '!=', TransactionType::CardCharges->value)
            ->min('occurred_on');

        return $first === null ? null : CarbonImmutable::parse($first)->format('Y-m');
    }
}
