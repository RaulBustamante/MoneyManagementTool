<?php

namespace App\Services\Allocation;

use App\Enums\AllocationDestination;
use App\Enums\EnvelopeType;
use App\Models\Account;
use App\Models\Ledger;
use App\Services\FreeMoney\FreeMoneyCalculator;
use App\Services\Rules\EnvelopeService;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;

/**
 * Money that arrives once, like a year-end bonus, goes whole to what the level asks for instead of
 * being split with the weekly rules (ONB-03). Only what is really free can be moved (RN-12).
 */
final class ExtraIncomeAllocator
{
    public function __construct(
        private readonly AllocationRulebook $_rules,
        private readonly FreeMoneyCalculator $_free,
        private readonly EnvelopeService $_envelopes,
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    /** @return int what was moved, which can be less than what arrived */
    public function allocate(Ledger $ledger, Account $arrivedIn, int $cents, AllocationDestination $to, CarbonImmutable $today): int
    {
        if ($to !== AllocationDestination::DebtExtra && $to !== AllocationDestination::ReserveTransfer) {
            return 0;
        }

        $free = max($this->_free->calculate($ledger, $today)->freeCents, 0);
        $on = $today->toDateString();
        if ($to === AllocationDestination::DebtExtra) {
            return $this->_envelopes->reserveFromFree($this->_rules->envelope($ledger->id, EnvelopeType::DebtExtra), $cents, $free, $on);
        }

        $reserve = $this->_rules->reserveAccount($this->_rules->current($ledger));
        $amount = $arrivedIn->for_living ? min($cents, $free) : $cents;
        if ($reserve === null || $reserve->is($arrivedIn) || $amount === 0) {
            return 0;
        }
        $this->_transactions->record($this->_composer->transfer($arrivedIn, $reserve, $amount, $on));

        return $amount;
    }
}
