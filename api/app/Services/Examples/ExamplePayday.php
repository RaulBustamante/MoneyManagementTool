<?php

namespace App\Services\Examples;

use App\Models\Account;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Accounts\AccountService;
use App\Services\Allocation\AllocationService;
use App\Services\Balances\AccountBalanceService;
use App\Services\Cycles\CycleCloseService;
use App\Services\Cycles\PaydayService;
use App\Services\FreeMoney\FreeMoneyCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Each example Thursday as a person lives it in the app: the pay arrives, every balance is confirmed
 * (one week the bank charged a fee nobody wrote down), the pay gets its destination and the week that
 * ended is closed with one adjustment.
 */
final class ExamplePayday
{
    /** By closed week: the adjustment chosen and whether the one before was met. */
    public const ADJUSTMENTS = [
        0 => ['Llevar comida dos días', null],
        1 => ['Esperar un día antes de comprar algo sin planear', false],
        2 => ['Quedarme dentro de mi tope de Comida fuera', true],
        3 => ['Ponerle tope a Casa', true],
    ];

    /** By week of the payday: what the bank says that the app did not know. */
    public const BANK_FEES = [2 => [3500, 'Comisión del banco']];

    public function __construct(
        private readonly PaydayService $_paydays,
        private readonly AccountService $_accounts,
        private readonly AccountBalanceService $_balances,
        private readonly FreeMoneyCalculator $_free,
        private readonly AllocationService $_allocations,
        private readonly CycleCloseService $_closes,
    ) {}

    public function live(Ledger $ledger, ExampleHousehold $home, int $week, CarbonImmutable $day): void
    {
        $on = $day->toDateString();
        $this->_paydays->deposit($ledger, ExampleFoto::PAY_CENTS, $on, [], (string) Str::uuid(), $day);

        foreach ($this->banks($ledger) as $account) {
            [$fee, $reason] = $account->is($home->bank) ? (self::BANK_FEES[$week] ?? [0, null]) : [0, null];
            $this->_accounts->reconcile($account, $this->_balances->naturalCents($account) - $fee, $on, $reason, (string) Str::uuid());
        }

        $board = $this->_allocations->board($ledger, $this->_free->calculate($ledger, $day));
        $rest = $board['rest_cents'] ?? null;
        if ($board !== null && ! $board['allocated'] && is_int($rest) && $rest > 0) {
            $this->_allocations->confirm($ledger, $rest, $day, (string) Str::uuid());
        }

        $ended = $this->_closes->pending($ledger, $day) ?? throw new \LogicException('The example payday has no week to close.');
        [$adjustment, $met] = self::ADJUSTMENTS[$week - 1];
        $this->_closes->close($ledger, $ended->from, $day, $adjustment, $met);
    }

    /** @return Collection<int, Account> */
    private function banks(Ledger $ledger): Collection
    {
        return Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->whereNull('system_key')->whereNull('archived_at')
            ->where(fn ($query) => $query->where('for_living', true)->orWhere('liquid', true))
            ->orderBy('id')->get();
    }
}
