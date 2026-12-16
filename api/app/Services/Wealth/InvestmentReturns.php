<?php

namespace App\Services\Wealth;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Support\Collection;

/**
 * What each long-term account is worth, what was put into it and what it earned, before and after
 * inflation (INV-01, INV-02). A new value and the dollar are what it earned; everything else that
 * moved it, the opening balance included, is what was put in. After inflation, each peso put in is
 * counted in UDI of its own day, so a peso of five years ago weighs what it was worth then.
 */
final class InvestmentReturns
{
    private const EARNED = [TransactionType::Valuation, TransactionType::FxRevaluation];

    public function __construct(
        private readonly UdiService $_udi,
    ) {}

    /**
     * @return list<array{id: int, name: string, type: string, institution: string|null, deductible: bool, value_cents: int, contributed_cents: int, gain_cents: int, nominal_percent: float|null, real_percent: float|null, since: string|null, valued_on: string|null}>
     */
    public function forLedger(int $ledgerId, string $today): array
    {
        $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->whereNull('system_key')->whereNull('archived_at')
            ->whereIn('type', [AccountType::Investment->value, AccountType::Retirement->value, AccountType::Housing->value])
            ->orderBy('id')->get();
        if ($accounts->isEmpty()) {
            return [];
        }

        $rows = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->whereIn('postings.account_id', $accounts->modelKeys())
            ->whereNull('t.voided_at')
            ->get(['postings.account_id', 'postings.amount_mxn_cents', 't.type', 't.occurred_on']);
        $first = $rows->min(fn ($row): string => substr((string) $row->occurred_on, 0, 10));
        $udi = $first === null ? [] : $this->_udi->since($first);
        $postings = $rows->groupBy('account_id');

        return $accounts->map(fn (Account $account): array => $this->line($account, $postings->get($account->id, collect()), $udi, $today))->values()->all();
    }

    /**
     * @param  Collection<int, object>  $postings
     * @param  array<string, string>  $udi
     * @return array{id: int, name: string, type: string, institution: string|null, deductible: bool, value_cents: int, contributed_cents: int, gain_cents: int, nominal_percent: float|null, real_percent: float|null, since: string|null, valued_on: string|null}
     */
    private function line(Account $account, Collection $postings, array $udi, string $today): array
    {
        $earned = array_map(fn (TransactionType $type): string => $type->value, self::EARNED);
        $isPut = fn ($row): bool => ! in_array((string) $row->type, $earned, true);
        $value = (int) $postings->sum('amount_mxn_cents');
        $contributed = (int) $postings->filter($isPut)->sum('amount_mxn_cents');
        $day = fn ($row): string => substr((string) $row->occurred_on, 0, 10);

        return [
            'id' => $account->id,
            'name' => $account->name,
            'type' => $account->type->value,
            'institution' => $account->institution,
            'deductible' => $account->deductible,
            'value_cents' => $value,
            'contributed_cents' => $contributed,
            'gain_cents' => $value - $contributed,
            'nominal_percent' => $contributed > 0 ? round(($value - $contributed) * 100 / $contributed, 1) : null,
            'real_percent' => $contributed > 0 ? $this->realPercent($postings->filter($isPut)->map(fn ($row): array => [$day($row), (int) $row->amount_mxn_cents])->values()->all(), $value, $udi, $today) : null,
            'since' => $postings->isEmpty() ? null : $postings->map($day)->min(),
            'valued_on' => $postings->where('type', TransactionType::Valuation->value)->map($day)->max(),
        ];
    }

    /**
     * @param  list<array{0: string, 1: int}>  $contributions  day and cents
     * @param  array<string, string>  $udi
     */
    private function realPercent(array $contributions, int $value, array $udi, string $today): ?float
    {
        $now = UdiService::on($udi, $today);
        if ($now === null) {
            return null;
        }
        $put = 0.0;
        foreach ($contributions as [$on, $cents]) {
            $then = UdiService::on($udi, $on);
            if ($then === null) {
                return null; // the UDI of that day is not kept yet
            }
            $put += $cents / (float) $then;
        }

        return $put > 0 ? round(($value / (float) $now / $put - 1) * 100, 1) : null;
    }
}
