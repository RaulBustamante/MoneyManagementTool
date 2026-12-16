<?php

namespace App\Services\Statements;

use App\Enums\CategoryKind;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Support\Collection;

/**
 * What came in and what went out in a span of days, by category (EST-02, NEG-05). Purchases without
 * interest count in full in the month they were made, as in accounting; VAT never touches a category,
 * so the business statement is already without it. One-off investments are counted apart, so the
 * result of running the business shows on its own.
 */
final class IncomeStatement
{
    /**
     * @return array{income: list<array{id: int, name: string, cents: int, one_off: bool}>, expenses: list<array{id: int, name: string, cents: int, one_off: bool}>, income_cents: int, expenses_cents: int, result_cents: int, spent_cents: int, unplanned_cents: int, one_off_cents: int, operating_cents: int}
     */
    public function between(int $ledgerId, string $from, string $to): array
    {
        $rows = $this->rows($ledgerId, $from, $to);
        $names = Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('id', $rows->pluck('category_id'))->pluck('name', 'id');
        $lines = fn (string $kind, int $sign): array => $rows->where('kind', $kind)
            ->map(fn ($row): array => ['id' => (int) $row->category_id, 'name' => (string) ($names[$row->category_id] ?? ''), 'cents' => $sign * (int) $row->mxn, 'one_off' => (bool) $row->one_off])
            ->filter(fn (array $line): bool => $line['cents'] !== 0)
            ->sortByDesc('cents')->values()->all();

        return [
            'income' => $lines(CategoryKind::Income->value, -1),
            'expenses' => $lines(CategoryKind::Expense->value, 1),
            ...$this->sums($rows),
        ];
    }

    /**
     * Only the totals, for the months of the history.
     *
     * @return array{income_cents: int, expenses_cents: int, result_cents: int, spent_cents: int, unplanned_cents: int, one_off_cents: int, operating_cents: int}
     */
    public function totals(int $ledgerId, string $from, string $to): array
    {
        return $this->sums($this->rows($ledgerId, $from, $to));
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array{income_cents: int, expenses_cents: int, result_cents: int, spent_cents: int, unplanned_cents: int, one_off_cents: int, operating_cents: int}
     */
    private function sums(Collection $rows): array
    {
        $income = -(int) $rows->where('kind', CategoryKind::Income->value)->sum('mxn');
        $expenses = (int) $rows->where('kind', CategoryKind::Expense->value)->sum('mxn');
        $oneOff = (int) $rows->where('kind', CategoryKind::Expense->value)->filter(fn ($row): bool => (bool) $row->one_off)->sum('mxn');

        return [
            'income_cents' => $income,
            'expenses_cents' => $expenses,
            'result_cents' => $income - $expenses,
            'spent_cents' => (int) $rows->sum('spent'),
            'unplanned_cents' => (int) $rows->sum('unplanned'),
            'one_off_cents' => $oneOff,
            'operating_cents' => $income - $expenses + $oneOff,
        ];
    }

    /** @return Collection<int, object> */
    private function rows(int $ledgerId, string $from, string $to): Collection
    {
        $expense = TransactionType::Expense->value;

        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('categories as c', 'c.id', '=', 'postings.category_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', [$from, $to.' 23:59:59'])
            ->groupBy('postings.category_id', 'c.kind', 'c.one_off')
            ->selectRaw(
                'postings.category_id, c.kind, c.one_off, SUM(postings.amount_mxn_cents) AS mxn,'
                .' SUM(CASE WHEN t.type = ? THEN postings.amount_mxn_cents ELSE 0 END) AS spent,'
                .' SUM(CASE WHEN t.type = ? AND t.planned = 0 THEN postings.amount_mxn_cents ELSE 0 END) AS unplanned',
                [$expense, $expense],
            )
            ->get();
    }
}
