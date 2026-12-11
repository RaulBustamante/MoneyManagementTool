<?php

namespace App\Services\FreeMoney;

use App\Enums\DebtType;
use App\Enums\EnvelopeType;
use App\Enums\ScheduledPaymentStatus;
use App\Models\Account;
use App\Models\Debt;
use App\Models\EnvelopeEntry;
use App\Models\EssentialBudget;
use App\Models\Ledger;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\AccountBalanceService;
use App\Services\Balances\CategorySpendingService;
use App\Services\Cards\CardReserveCalculator;
use App\Services\Cycles\PayCycleService;
use App\Services\Fx\FxQuote;
use App\Services\Fx\FxService;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * RN-02: Libre = living accounts (valued today) − payments due until the next payday (not payroll)
 * − card reserve − essential still pending in the cycle − envelopes. Each peso is set aside once (RN-01):
 * card statements live only in the card reserve and card envelopes only there too.
 */
final class FreeMoneyCalculator
{
    public function __construct(
        private readonly PayCycleService $_cycles,
        private readonly AccountBalanceService $_balances,
        private readonly CategorySpendingService $_spending,
        private readonly CardReserveCalculator $_cards,
        private readonly FxService $_fx,
    ) {}

    public function calculate(Ledger $ledger, CarbonImmutable $today): FreeMoney
    {
        if (! $ledger->isPersonal()) {
            throw new \DomainException('The free amount only exists in the personal ledger (LIB-03).');
        }

        $userId = $ledger->ownerId();
        $todayOn = $today->toDateString();
        $cycle = $this->_cycles->window($ledger, $today);
        // When the pay is late the payday is already behind: whatever fell due since then still counts.
        $horizon = max($cycle->nextPayday ?? $todayOn, $todayOn);
        $missing = [];
        $lines = [];

        $living = 0;
        $balances = $this->_balances->forLedger($ledger->id);
        $accounts = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->where('for_living', true)->whereNull('archived_at')
            ->get(['id', 'currency']);
        foreach ($accounts as $account) {
            $native = $balances[$account->id]['cents'] ?? 0;
            [$value, $quote] = $this->toMxn($native, $account->currency, $todayOn, $userId, $missing);
            $living += $value;
            $lines[] = ['group' => 'living', 'account_id' => $account->id, 'currency' => $account->currency, 'native_cents' => $native,
                'cents' => $value, 'rate' => $quote?->rate, 'rate_on' => $quote?->on, 'rate_source' => $quote?->source];
        }

        $due = 0;
        $payments = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->where('payroll_deducted', false)
            ->whereNull('card_statement_id')
            ->whereDate('due_on', '<=', $horizon)
            ->where(fn ($q) => $q->whereNull('debt_id')->orWhereNotIn('debt_id',
                Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->where('type', DebtType::CreditCard->value)))
            ->orderBy('due_on')
            ->get(['id', 'amount_cents', 'paid_cents', 'currency', 'due_on']);
        foreach ($payments as $payment) {
            [$value] = $this->toMxn($payment->remainingCents(), $payment->currency, $todayOn, $userId, $missing);
            $due += $value;
            $lines[] = ['group' => 'due', 'scheduled_payment_id' => $payment->id, 'due_on' => $payment->due_on->toDateString(), 'cents' => $value];
        }

        $reserve = 0;
        foreach ($this->_cards->forLedger($ledger->id, $horizon, $todayOn) as $card) {
            [$value] = $this->toMxn($card->reserveCents(), $card->currency, $todayOn, $userId, $missing);
            $reserve += $value;
            $lines[] = ['group' => 'card', 'debt_id' => $card->debtId, 'pending_statement_cents' => $card->pendingStatementCents,
                'envelope_pre_cut_cents' => $card->envelopePreCutCents, 'envelope_post_cut_cents' => $card->envelopePostCutCents,
                'last_cut_on' => $card->lastCutOn, 'cents' => $value];
        }

        $essential = 0;
        $budgets = EssentialBudget::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->get(['category_id', 'weekly_cents', 'currency']);
        $spent = $this->_spending->spent($ledger->id, $budgets->pluck('category_id')->map(fn ($id) => (int) $id)->all(), $cycle->startedOn, $todayOn);
        foreach ($budgets as $budget) {
            [$weekly] = $this->toMxn($budget->weekly_cents, $budget->currency, $todayOn, $userId, $missing);
            $pending = max($weekly - ($spent[$budget->category_id] ?? 0), 0);
            $essential += $pending;
            $lines[] = ['group' => 'essential', 'category_id' => $budget->category_id, 'budget_cents' => $weekly, 'cents' => $pending];
        }

        $envelopes = 0;
        $sums = EnvelopeEntry::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->counting()
            ->join('envelopes as e', 'e.id', '=', 'envelope_entries.envelope_id')
            ->where('envelope_entries.ledger_id', $ledger->id)
            ->where('e.ledger_id', $ledger->id)
            ->where('e.type', '!=', EnvelopeType::CardPayment->value)
            ->whereNull('e.deleted_at')
            ->groupBy('e.id', 'e.currency')
            ->selectRaw('e.id AS envelope_id, e.currency, SUM(envelope_entries.amount_cents) AS cents')
            ->get();
        foreach ($sums as $sum) {
            [$value] = $this->toMxn((int) $sum->cents, $sum->currency, $todayOn, $userId, $missing);
            $envelopes += $value;
            $lines[] = ['group' => 'envelope', 'envelope_id' => (int) $sum->envelope_id, 'cents' => $value];
        }

        return new FreeMoney(
            $living - $due - $reserve - $essential - $envelopes,
            $living, $due, $reserve, $essential, $envelopes,
            $cycle, $lines, array_values(array_unique($missing)),
        );
    }

    /**
     * @param  list<string>  $missing
     * @return array{0: int, 1: FxQuote|null}
     */
    private function toMxn(int $cents, string $currency, string $on, int $userId, array &$missing): array
    {
        if ($currency === Money::BASE_CURRENCY) {
            return [$cents, null];
        }

        $quote = $this->_fx->quote($currency, $on, $userId);
        if ($quote === null) {
            $missing[] = $currency;

            return [0, null];
        }

        return [Money::convert($cents, $quote->rate), $quote];
    }
}
