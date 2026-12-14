<?php

namespace App\Services\Overview;

use App\Models\Account;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\AccountBalanceService;
use App\Services\Balances\CategorySpendingService;
use App\Services\Business\BusinessSummary;
use App\Services\Cycles\CycleCloseService;
use App\Services\Cycles\CycleWindow;
use App\Services\Cycles\PayCycleService;
use App\Services\FreeMoney\FreeMoney;
use App\Services\FreeMoney\FreeMoneyCalculator;
use App\Services\Plan\PlanBoard;
use App\Services\Wishes\WishListService;
use Carbon\CarbonImmutable;

/**
 * Everything the main screens show for one ledger, in one read: the app paints Hoy with a single
 * request and answers "¿Me alcanza?" with data it already has (NFR-02, ALC-01).
 */
final class OverviewBuilder
{
    public function __construct(
        private readonly FreeMoneyCalculator $_free,
        private readonly PayCycleService $_cycles,
        private readonly AccountBalanceService $_balances,
        private readonly CategorySpendingService $_spending,
        private readonly BusinessSummary $_business,
        private readonly LedgerCatalog $_catalog,
        private readonly CommitmentBoard $_board,
        private readonly CycleCloseService $_closes,
        private readonly PlanBoard $_plan,
        private readonly WishListService $_wishes,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Ledger $ledger, CarbonImmutable $today): array
    {
        $personal = $ledger->isPersonal();
        $free = $personal ? $this->_free->calculate($ledger, $today) : null;
        $cycle = $free?->cycle ?? $this->_cycles->window($ledger, $today);
        $balances = $this->_balances->forLedger($ledger->id);
        $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->whereNull('system_key')->whereNull('archived_at')->orderBy('id')->get();
        $debts = $this->_board->debts($ledger, $accounts, $balances, $today);

        return [
            'today' => $today->toDateString(),
            'ledger' => [
                'id' => $ledger->id,
                'type' => $ledger->type->value,
                'name' => $ledger->name,
                'setup_step' => $ledger->setup_step,
                'setup_completed' => $ledger->setup_completed_at !== null,
            ],
            'free' => $free === null ? null : $this->free($free),
            'cycle' => $this->cycle($cycle),
            'closing' => $personal ? $this->_closes->pending($ledger, $today)?->toArray() : null,
            'adjustment' => $personal ? $this->_closes->adjustment($ledger) : null,
            'pay' => $personal ? $this->_board->pay($ledger, $cycle) : null,
            'accounts' => $this->_catalog->accounts($ledger, $accounts, $balances, $today),
            'categories' => $this->_catalog->categories($ledger, $cycle->startedOn, $today->toDateString()),
            'envelopes' => $this->_catalog->envelopes($ledger),
            'debts' => $debts,
            'agenda' => $this->_board->agenda($ledger, $debts, $today),
            'benefits' => $personal ? $this->_board->benefits($ledger) : [],
            'wishes' => $personal ? $this->_wishes->pending($ledger) : [],
            'fx' => $this->_catalog->rates($ledger, $accounts, $today),
            'spending' => $this->_spending->totals($ledger->id, $cycle->startedOn, $today->toDateString()),
            ...$this->_plan->build($ledger, $free, $accounts, $balances, $today),
            'business' => $personal ? null : $this->_business->build($ledger, $balances, $today),
        ];
    }

    /** @return array<string, mixed> */
    private function free(FreeMoney $free): array
    {
        return [
            'free_cents' => $free->freeCents,
            'missing_rates' => $free->missingRates,
            'living_cents' => $free->livingCents,
            'due_payments_cents' => $free->duePaymentsCents,
            'card_reserve_cents' => $free->cardReserveCents,
            'essential_pending_cents' => $free->essentialPendingCents,
            'envelopes_cents' => $free->envelopesCents,
            'lines' => $free->lines,
        ];
    }

    /** @return array<string, mixed> */
    private function cycle(CycleWindow $cycle): array
    {
        return [
            'started_on' => $cycle->startedOn,
            'next_payday' => $cycle->nextPayday,
            'is_payday_today' => $cycle->isPaydayToday,
            'is_pay_overdue' => $cycle->isPayOverdue,
            'iso_week' => $cycle->isoWeek,
        ];
    }
}
