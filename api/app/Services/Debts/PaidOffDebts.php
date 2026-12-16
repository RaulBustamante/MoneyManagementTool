<?php

namespace App\Services\Debts;

use App\Enums\SystemCategory;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Debt;
use App\Models\Ledger;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Support\Collection;

/**
 * The debts already paid off and closed, with everything they cost against what was borrowed (COM-09).
 */
final class PaidOffDebts
{
    private const COSTS = [SystemCategory::Interest, SystemCategory::InterestVat, SystemCategory::Fees, SystemCategory::Insurance];

    /**
     * @return list<array{id: int, name: string, type: string, from: string|null, paid_off_on: string, original_cents: int, paid_cents: int, cost_cents: int, cost_percent: int|null}>
     */
    public function of(Ledger $ledger): array
    {
        $debts = Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledger->id)->get()->keyBy('account_id');
        $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('id', $debts->keys()->all())->whereNotNull('archived_at')->orderByDesc('archived_at')->get();
        if ($accounts->isEmpty()) {
            return [];
        }
        $ids = $accounts->pluck('id')->all();
        $own = $this->onOwnAccounts($ids)->keyBy('account_id');
        $alongside = $this->paidAlongside($ledger->id, $ids);

        return $accounts->map(function (Account $account) use ($debts, $own, $alongside): array {
            $debt = $debts->get($account->id);
            $row = $own->get($account->id);
            $extra = (int) ($alongside[$account->id] ?? 0);
            $original = $debt?->original_cents ?? (int) ($row->borrowed ?? 0);
            $cost = (int) ($row->charged ?? 0) + $extra;

            return [
                'id' => (int) $debt?->id,
                'name' => (string) $account->name,
                'type' => (string) $debt?->type?->value,
                'from' => $row?->first_day === null ? null : substr((string) $row->first_day, 0, 10),
                'paid_off_on' => $account->archived_at->toDateString(),
                'original_cents' => $original,
                'paid_cents' => (int) ($row->paid ?? 0) + $extra,
                'cost_cents' => $cost,
                'cost_percent' => $original > 0 ? (int) round($cost * 100 / $original) : null,
            ];
        })->values()->all();
    }

    /**
     * What went into each debt and what came out of it, by kind of movement, in one query.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Posting>
     */
    private function onOwnAccounts(array $ids): Collection
    {
        $neither = [TransactionType::Adjustment->value, TransactionType::FxRevaluation->value];
        $charges = TransactionType::CardCharges->value;
        $opening = TransactionType::OpeningBalance->value;

        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->whereIn('postings.account_id', $ids)->whereNull('t.voided_at')
            ->groupBy('postings.account_id')
            ->selectRaw(
                'postings.account_id, MIN(t.occurred_on) AS first_day,'
                .' SUM(CASE WHEN postings.amount_mxn_cents > 0 AND t.type NOT IN (?, ?, ?) THEN postings.amount_mxn_cents ELSE 0 END) AS paid,'
                .' SUM(CASE WHEN postings.amount_mxn_cents < 0 AND t.type NOT IN (?, ?, ?) THEN -postings.amount_mxn_cents ELSE 0 END) AS borrowed,'
                .' SUM(CASE WHEN postings.amount_mxn_cents < 0 AND t.type = ? THEN -postings.amount_mxn_cents ELSE 0 END) AS charged',
                [$opening, ...$neither, $charges, ...$neither, $charges],
            )
            ->get();
    }

    /**
     * Interest, its VAT, fees and insurance paid together with a payment, as loans do.
     *
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function paidAlongside(int $ledgerId, array $ids): array
    {
        $costs = Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('ledger_id', $ledgerId)
            ->whereIn('system_key', array_map(fn (SystemCategory $key): string => $key->value, self::COSTS))->pluck('id')->all();
        if ($costs === []) {
            return [];
        }

        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('postings as d', 'd.transaction_id', '=', 'postings.transaction_id')
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->whereIn('d.account_id', $ids)->where('d.amount_mxn_cents', '>', 0)
            ->whereIn('postings.category_id', $costs)->whereNull('t.voided_at')
            ->where('t.type', '!=', TransactionType::CardCharges->value)
            ->groupBy('d.account_id')
            ->selectRaw('d.account_id AS debt_account, SUM(postings.amount_mxn_cents) AS cost')
            ->pluck('cost', 'debt_account')->map(fn (mixed $cents): int => (int) $cents)->all();
    }
}
