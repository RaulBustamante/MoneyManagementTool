<?php

namespace App\Services\Wealth;

use App\Models\Debt;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\UdiValue;
use App\Services\Balances\AccountBalanceService;
use App\Services\Debts\DebtProductivity;
use App\Services\Plan\EssentialCost;
use Carbon\CarbonImmutable;

/**
 * Fase 3 · Patrimonio in one answer (INV-01 to INV-07): long-term accounts with what they earned,
 * deductible retirement contributions, wealth goals, passive income against the essential cost and
 * the debts with their review of the four conditions.
 */
final class WealthBoard
{
    public function __construct(
        private readonly AccountBalanceService $_balances,
        private readonly InvestmentReturns $_returns,
        private readonly RetirementContributions $_retirement,
        private readonly WealthGoals $_goals,
        private readonly PassiveIncome $_passive,
        private readonly EssentialCost $_essential,
    ) {}

    /** @return array<string, mixed> */
    public function build(Ledger $ledger, CarbonImmutable $today): array
    {
        $balances = $this->_balances->forLedger($ledger->id);
        $essentialDaily = (int) round((float) $this->_essential->daily($ledger, $today)['cents']);
        $udi = UdiValue::query()->orderByDesc('value_on')->first(['value_on', 'value']);

        return [
            'investments' => $this->_returns->forLedger($ledger->id, $today->toDateString()),
            'retirement' => $this->_retirement->summary($ledger->id, $today),
            'goals' => $this->_goals->forLedger($ledger->id, $balances, $today),
            'passive' => $this->_passive->summary($ledger->id, $essentialDaily, $today),
            'debts' => $this->debts($ledger->id, $balances),
            'worst_case_months' => DebtProductivity::WORST_CASE_MONTHS,
            'udi' => $udi === null ? null : ['on' => $udi->value_on->toDateString(), 'value' => (string) $udi->value],
        ];
    }

    /**
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return list<array{id: int, name: string, type: string, owed_cents: int, cat: string|null, productive: bool, checked_on: string|null}>
     */
    private function debts(int $ledgerId, array $balances): array
    {
        return Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->with('account')->where('ledger_id', $ledgerId)->orderBy('id')->get()
            ->filter(fn (Debt $debt): bool => $debt->account !== null && $debt->account->archived_at === null && ($balances[$debt->account_id]['mxn'] ?? 0) < 0)
            ->map(fn (Debt $debt): array => [
                'id' => $debt->id,
                'name' => $debt->account->name,
                'type' => $debt->type->value,
                'owed_cents' => -$balances[$debt->account_id]['mxn'],
                'cat' => $debt->cat,
                'productive' => $debt->productive,
                'checked_on' => $debt->productive_checked_on?->toDateString(),
            ])->values()->all();
    }
}
