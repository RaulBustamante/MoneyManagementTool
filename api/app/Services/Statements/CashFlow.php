<?php

namespace App\Services\Statements;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Database\Eloquent\Builder;

/**
 * How the money at hand moved in a span of days (EST-02): what there was, what came in and went out by
 * kind of movement, and what is left. Money at hand is every account to live on or that can be used
 * at once; moving money between them is not a flow.
 */
final class CashFlow
{
    /**
     * @return array{opening_cents: int, lines: list<array{type: string, cents: int}>, closing_cents: int}
     */
    public function between(int $ledgerId, string $from, string $to): array
    {
        $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->whereNull('system_key')->whereIn('type', AccountType::assets())
            ->where(fn (Builder $query) => $query->where('liquid', true)->orWhere('for_living', true))
            ->pluck('id')->all();
        if ($accounts === []) {
            return ['opening_cents' => 0, 'lines' => [], 'closing_cents' => 0];
        }

        $opening = (int) $this->postings($accounts)->where('t.occurred_on', '<', $from)->sum('postings.amount_mxn_cents');
        $lines = $this->postings($accounts)->whereBetween('t.occurred_on', [$from, $to.' 23:59:59'])
            ->groupBy('t.type')->selectRaw('t.type, SUM(postings.amount_mxn_cents) AS mxn')->get()
            ->map(fn ($row): array => ['type' => (string) $row->type, 'cents' => (int) $row->mxn])
            ->filter(fn (array $line): bool => $line['cents'] !== 0)
            ->sortBy('type')->values()->all();

        return ['opening_cents' => $opening, 'lines' => $lines, 'closing_cents' => $opening + array_sum(array_column($lines, 'cents'))];
    }

    /**
     * @param  list<int>  $accounts
     * @return Builder<Posting>
     */
    private function postings(array $accounts): Builder
    {
        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->whereIn('postings.account_id', $accounts)
            ->whereNull('t.voided_at');
    }
}
