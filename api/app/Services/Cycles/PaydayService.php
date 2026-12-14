<?php

namespace App\Services\Cycles;

use App\Models\Cycle;
use App\Models\Ledger;
use App\Services\Balances\CategorySpendingService;
use App\Services\FreeMoney\FreeMoneyCalculator;
use App\Services\Transactions\PayrollDeduction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Payday ends a cycle and starts the next one. What was still free at that moment is what was left over
 * of the week, and it cannot be worked out later, so it is kept with the deposit (CIE-02). So are the
 * caps of that week, which the new pay can change.
 */
final class PaydayService
{
    public function __construct(
        private readonly PayCycleService $_cycles,
        private readonly FreeMoneyCalculator $_free,
        private readonly CategorySpendingService $_spending,
    ) {}

    /**
     * @param  list<PayrollDeduction>  $deductions
     */
    public function deposit(Ledger $ledger, int $netCents, string $on, array $deductions, string $clientUuid, CarbonImmutable $today): Cycle
    {
        return DB::transaction(function () use ($ledger, $netCents, $on, $deductions, $clientUuid, $today): Cycle {
            $before = $this->_free->calculate($ledger, $today);
            $cycle = $this->_cycles->recordPayDeposit($ledger, $netCents, $on, $deductions, $clientUuid);
            if ($cycle->wasRecentlyCreated) {
                $cycle->forceFill([
                    'opening_free_cents' => $before->isStale() ? null : $before->freeCents,
                    'opening_caps' => $this->_spending->caps($ledger->id),
                ])->save();
            }

            return $cycle;
        });
    }
}
