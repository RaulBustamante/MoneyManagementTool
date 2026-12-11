<?php

namespace App\Services\Balances;

use App\Enums\AccountNature;
use App\Models\Account;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;

/**
 * Balances are always computed from valid postings, never stored (RN-19).
 */
final class AccountBalanceService
{
    /**
     * @return array<int, array{cents: int, mxn: int}> keyed by account id
     */
    public function forLedger(int $ledgerId): array
    {
        return $this->query()->where('postings.ledger_id', $ledgerId)->get()
            ->mapWithKeys(fn ($row) => [(int) $row->account_id => ['cents' => (int) $row->cents, 'mxn' => (int) $row->mxn]])
            ->all();
    }

    /**
     * @return array{cents: int, mxn: int}
     */
    public function of(Account $account): array
    {
        $row = $this->query()->where('postings.account_id', $account->id)->first();

        return ['cents' => (int) ($row->cents ?? 0), 'mxn' => (int) ($row->mxn ?? 0)];
    }

    /**
     * Balance as people read it: what you have for assets, what you owe for liabilities.
     */
    public function naturalCents(Account $account): int
    {
        $cents = $this->of($account)['cents'];

        return $account->type->nature() === AccountNature::Asset ? $cents : -$cents;
    }

    private function query()
    {
        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->whereNotNull('postings.account_id')
            ->whereNull('t.voided_at')
            ->groupBy('postings.account_id')
            ->selectRaw('postings.account_id, SUM(postings.amount_cents) AS cents, SUM(postings.amount_mxn_cents) AS mxn');
    }
}
