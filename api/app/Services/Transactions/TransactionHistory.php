<?php

namespace App\Services\Transactions;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Ledger;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The list of movements, newest first (MOV-05).
 */
final class TransactionHistory
{
    private const PER_PAGE = 50;

    /**
     * @param  string  $filter  all (what counts), unplanned or voided
     * @return CursorPaginator<int, Transaction>
     */
    public function page(Ledger $ledger, string $filter): CursorPaginator
    {
        $query = $this->query($ledger->id);
        match ($filter) {
            'unplanned' => $query->whereNull('voided_at')->where('type', TransactionType::Expense->value)->where('planned', false),
            'voided' => $query->whereNotNull('voided_at'),
            default => $query->whereNull('voided_at'),
        };

        return $query->cursorPaginate(self::PER_PAGE);
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function latestOf(Account $account, int $limit): Collection
    {
        return $this->query($account->ledger_id)
            ->whereNull('voided_at')
            ->whereIn('id', Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('transaction_id')->where('account_id', $account->id))
            ->limit($limit)
            ->get();
    }

    /** @return Builder<Transaction> */
    private function query(int $ledgerId): Builder
    {
        return Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)
            ->with([
                'postings' => fn ($q) => $q->withoutGlobalScope(OwnedByAuthenticatedUser::class)->orderBy('id'),
                // Names of closed accounts and categories still show in the history.
                'postings.account' => fn ($q) => $q->withoutGlobalScopes()->select(['id', 'type', 'name', 'currency', 'system_key']),
                'postings.category' => fn ($q) => $q->withoutGlobalScopes()->select(['id', 'kind', 'name', 'system_key']),
            ])
            ->orderByDesc('occurred_on')->orderByDesc('id');
    }
}
