<?php

namespace App\Services\Balances;

use App\Models\Category;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;

final class CategorySpendingService
{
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
