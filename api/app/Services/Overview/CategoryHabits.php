<?php

namespace App\Services\Overview;

use App\Enums\TransactionType;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;

/**
 * What someone usually spends on and from which account, read from their latest expenses (MOV-02):
 * the frequent ones come first and the account is already the right one.
 */
final class CategoryHabits
{
    private const SAMPLE = 200;

    /**
     * @return array<int, array{uses: int, account_id: int|null}> keyed by category id
     */
    public function forLedger(int $ledgerId): array
    {
        $recent = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)
            ->where('type', TransactionType::Expense->value)
            ->whereNull('voided_at')
            ->orderByDesc('occurred_on')->orderByDesc('id')
            ->limit(self::SAMPLE)
            ->pluck('id');
        $lines = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('transaction_id', $recent)
            ->orderBy('id')
            ->get(['transaction_id', 'account_id', 'category_id'])
            ->groupBy('transaction_id');

        $habits = [];
        foreach ($recent as $id) {
            $categoryId = $lines[$id]->firstWhere('category_id', '!=', null)?->category_id;
            if ($categoryId === null) {
                continue;
            }
            $habits[$categoryId] ??= ['uses' => 0, 'account_id' => $lines[$id]->firstWhere('account_id', '!=', null)?->account_id];
            $habits[$categoryId]['uses']++;
        }

        return $habits;
    }
}
