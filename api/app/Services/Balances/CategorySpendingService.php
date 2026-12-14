<?php

namespace App\Services\Balances;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Closure;
use Illuminate\Database\Eloquent\Builder;

final class CategorySpendingService
{
    /** A purchase without interest weighs on the week by its monthly installment (MOV-05, CIE-03). */
    public const MONTHLY_SHARE = 'ROUND(postings.amount_mxn_cents / COALESCE(t.installment_months, 1.0))';

    /**
     * MXN cents posted to each category between two dates (inclusive), voided transactions excluded.
     *
     * @param  list<int>  $categoryIds
     * @return array<int, int>
     */
    public function spent(int $ledgerId, array $categoryIds, string $from, string $to): array
    {
        if ($categoryIds === []) {
            return [];
        }

        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereIn('postings.category_id', $categoryIds)
            ->whereNull('t.voided_at')
            // Whole days on every engine (SQLite keeps a time part); the plain range keeps the MySQL index.
            ->whereBetween('t.occurred_on', [$from, $to.' 23:59:59'])
            ->groupBy('postings.category_id')
            ->selectRaw('postings.category_id, SUM(postings.amount_mxn_cents) AS mxn')
            ->pluck('mxn', 'category_id')
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    /**
     * Expenses between two dates and how much of them was not planned (MOV-05). A purchase without
     * interest counts by its monthly installment, which is what weighs on the budget.
     *
     * @return array{total_cents: int, unplanned_cents: int}
     */
    public function totals(int $ledgerId, string $from, string $to): array
    {
        return $this->sumOf($ledgerId, fn (Builder $query) => $query->whereNull('t.voided_at')->whereBetween('t.occurred_on', [$from, $to.' 23:59:59']));
    }

    /**
     * The same totals over any set of transactions.
     *
     * @param  Closure(Builder<Posting>): mixed  $which  the transactions that count, aliased as "t"
     * @return array{total_cents: int, unplanned_cents: int}
     */
    public function sumOf(int $ledgerId, Closure $which): array
    {
        $share = self::MONTHLY_SHARE;
        $query = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.ledger_id', $ledgerId)
            ->where('t.type', TransactionType::Expense->value)
            ->whereNotNull('postings.category_id')
            ->selectRaw("SUM({$share}) AS total, SUM(CASE WHEN t.planned = 0 THEN {$share} ELSE 0 END) AS unplanned");
        $which($query);
        $row = $query->first();

        return ['total_cents' => (int) ($row->total ?? 0), 'unplanned_cents' => (int) ($row->unplanned ?? 0)];
    }

    /**
     * Weekly caps in force, by category (APA-02).
     *
     * @return array<int, int>
     */
    public function caps(int $ledgerId): array
    {
        return Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->whereNotNull('weekly_cap_cents')->whereNull('archived_at')
            ->orderBy('id')
            ->pluck('weekly_cap_cents', 'id')
            ->map(fn ($cents): int => (int) $cents)
            ->all();
    }

    /**
     * What is left of a weekly cap in the cycle (RN-11): a cap limits spending inside the free amount,
     * it does not take money out of it. Null when the category has no cap.
     */
    public function capRemaining(Category $category, string $cycleStart, string $today): ?int
    {
        if ($category->weekly_cap_cents === null) {
            return null;
        }

        $spent = $this->spent($category->ledger_id, [$category->id], $cycleStart, $today)[$category->id] ?? 0;

        return $category->weekly_cap_cents - $spent;
    }
}
