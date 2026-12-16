<?php

namespace App\Services\Plan;

use App\Models\Account;
use App\Models\Ledger;
use App\Services\Allocation\AllocationRulebook;
use App\Services\Allocation\AllocationService;
use App\Services\FreeMoney\FreeMoney;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Where a person is on the way and the numbers behind it (NIV-01 to NIV-03). It only exists in the
 * personal ledger.
 */
final class PlanBoard
{
    public function __construct(
        private readonly IndicatorService $_indicators,
        private readonly LevelService $_levels,
        private readonly AllocationService $_allocations,
        private readonly AllocationRulebook $_rules,
        private readonly Baseline $_baseline,
    ) {}

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @param  FreeMoney|null  $free  null in the business ledger
     * @return array{indicators: array<string, mixed>|null, level: array<string, mixed>|null, allocation: array<string, mixed>|null, allocation_rules: array<string, mixed>|null, baseline: array<string, mixed>|null}
     */
    public function build(Ledger $ledger, ?FreeMoney $free, Collection $accounts, array $balances, CarbonImmutable $today): array
    {
        if ($free === null) {
            return ['indicators' => null, 'level' => null, 'allocation' => null, 'allocation_rules' => null, 'baseline' => null];
        }
        $indicators = $this->_indicators->build($ledger, $accounts, $balances, $today);

        return [
            'indicators' => $indicators,
            // The level goes first: it decides which rules are suggested.
            'level' => $this->_levels->evaluate($ledger, $indicators, $balances, $today),
            'allocation' => $this->_allocations->board($ledger, $free),
            'allocation_rules' => $this->_rules->toArray($ledger),
            'baseline' => $this->_baseline->of($ledger),
        ];
    }
}
