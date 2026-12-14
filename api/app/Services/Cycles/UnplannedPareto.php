<?php

namespace App\Services\Cycles;

use App\Enums\TransactionType;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Balances\CategorySpendingService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where the unplanned money of a week went, largest first (CIE-03). A purchase without interest counts
 * by its monthly installment, as in the total.
 */
final class UnplannedPareto
{
    private const MAX_NOTES = 3;

    /**
     * @return list<array{id: int, cents: int, count: int, percent: int}> by category id
     */
    public function between(int $ledgerId, string $from, string $to): array
    {
        $rows = $this->unplanned($ledgerId, $from, $to)
            ->groupBy('postings.category_id')
            ->selectRaw('postings.category_id, SUM('.CategorySpendingService::MONTHLY_SHARE.') AS cents, COUNT(DISTINCT t.id) AS purchases')
            ->orderByDesc('cents')->orderBy('postings.category_id')
            ->get();
        $total = (int) $rows->sum('cents');

        return $rows->map(fn (Posting $row): array => [
            'id' => (int) $row->category_id,
            'cents' => (int) $row->cents,
            'count' => (int) $row->purchases,
            'percent' => $total > 0 ? (int) round((int) $row->cents * 100 / $total) : 0,
        ])->all();
    }

    /**
     * What the person wrote next to those expenses (MOV-07). Notes are encrypted and never kept with the
     * week, so only the week being reviewed shows them.
     *
     * @return array<int, list<string>> by category id
     */
    public function notes(int $ledgerId, string $from, string $to): array
    {
        $categories = $this->unplanned($ledgerId, $from, $to)->whereNotNull('t.note')
            ->orderByDesc('postings.amount_mxn_cents')
            ->get(['t.id as noted_id', 'postings.category_id'])
            ->pluck('category_id', 'noted_id');
        $notes = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('id', $categories->keys())->get(['id', 'note'])->pluck('note', 'id');

        return $categories->map(fn ($categoryId, $id): array => ['category_id' => (int) $categoryId, 'note' => (string) $notes[$id]])
            ->groupBy('category_id')
            ->map(fn ($group): array => $group->pluck('note')->unique()->take(self::MAX_NOTES)->values()->all())
            ->all();
    }

    /** @return Builder<Posting> */
    private function unplanned(int $ledgerId, string $from, string $to): Builder
    {
        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereNotNull('postings.category_id')
            ->where('t.type', TransactionType::Expense->value)
            ->where('t.planned', false)
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', [$from, $to.' 23:59:59']);
    }
}
