<?php

namespace App\Services\Debts;

use App\Enums\ScheduledPaymentStatus;
use App\Models\Account;
use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\InstallmentPlan;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Balances\AccountBalanceService;
use App\Services\Balances\AverageBalance;
use App\Services\Transactions\TransactionHistory;
use App\Services\Transactions\TransactionPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * One debt up close: its statements, its purchases without interest, what it costs and its latest
 * movements (COM-02, COM-03, COM-07).
 */
final class DebtDetail
{
    private const STATEMENTS = 6;

    private const MOVEMENTS = 10;

    private const CARD_PERIOD_DAYS = 30;

    public function __construct(
        private readonly AccountBalanceService $_balances,
        private readonly AverageBalance $_average,
        private readonly InterestEstimator $_interest,
        private readonly TransactionHistory $_history,
        private readonly TransactionPresenter $_presenter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Debt $debt, CarbonImmutable $today): array
    {
        $account = Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($debt->account_id);
        $owed = $this->_balances->naturalCents($account);
        $statements = CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $debt->id)->orderByDesc('cut_on')->limit(self::STATEMENTS)->get();
        $plans = $this->activePlans($debt);
        $unbilled = $plans->sum(fn (InstallmentPlan $plan) => $this->remainingCents($plan));
        $limit = $statements->first()?->credit_limit_cents;

        return [
            'statements' => $statements->map(fn (CardStatement $s): array => $this->statement($s))->values()->all(),
            'available_cents' => $limit === null ? null : max($limit - $owed, 0),
            'installment_plans' => $plans->map(fn (InstallmentPlan $p): array => $this->plan($p, $statements->first()?->cut_on?->toDateString()))->values()->all(),
            'interest' => $this->interest($debt, $account, $owed, (int) $unbilled, $statements->first(), $today),
            'movements' => $this->_history->latestOf($account, self::MOVEMENTS)->map(fn (Transaction $t): array => $this->_presenter->present($t))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function statement(CardStatement $statement): array
    {
        return [
            'id' => $statement->id,
            'cut_on' => $statement->cut_on->toDateString(),
            'due_on' => $statement->due_on->toDateString(),
            'statement_balance_cents' => $statement->statement_balance_cents,
            'minimum_payment_cents' => $statement->minimum_payment_cents,
            'no_interest_payment_cents' => $statement->no_interest_payment_cents,
            'planned_payment_cents' => $statement->planned_payment_cents,
            'interest_cents' => $statement->interest_cents,
            'interest_vat_cents' => $statement->interest_vat_cents,
            'fees_cents' => $statement->fees_cents,
            'credit_limit_cents' => $statement->credit_limit_cents,
        ];
    }

    /** @return Collection<int, InstallmentPlan> */
    private function activePlans(Debt $debt): Collection
    {
        return InstallmentPlan::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $debt->id)
            ->whereColumn('billed_count', '<', 'months')
            ->whereIn('purchase_transaction_id', Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->whereNull('voided_at'))
            ->with(['purchase' => fn ($q) => $q->withoutGlobalScope(OwnedByAuthenticatedUser::class)])
            ->orderBy('id')
            ->get();
    }

    /**
     * The installments left fall on the next cuts, one a month (COM-03).
     *
     * @return array<string, mixed>
     */
    private function plan(InstallmentPlan $plan, ?string $lastCut): array
    {
        $from = CarbonImmutable::parse($lastCut ?? $plan->purchase->occurred_on->toDateString());

        return [
            'id' => $plan->id,
            'description' => $plan->description,
            'monthly_cents' => $plan->monthly_cents,
            'billed_count' => $plan->billed_count,
            'months' => $plan->months,
            'remaining_cents' => $this->remainingCents($plan),
            'ends_on' => $from->addMonthsNoOverflow($plan->months - $plan->billed_count)->toDateString(),
        ];
    }

    private function remainingCents(InstallmentPlan $plan): int
    {
        return $plan->total_cents - $plan->monthly_cents * $plan->billed_count;
    }

    /**
     * @return array{days: int, average_cents: int, interest_cents: int, vat_cents: int}|null null without a rate or a balance
     */
    private function interest(Debt $debt, Account $account, int $owed, int $unbilled, ?CardStatement $last, CarbonImmutable $today): ?array
    {
        if ($debt->ordinary_rate === null || $owed <= 0) {
            return null;
        }

        $days = $debt->isCreditCard() ? self::CARD_PERIOD_DAYS : $this->installmentDays($debt);
        $from = $last !== null && $last->cut_on->toDateString() < $today->toDateString()
            ? CarbonImmutable::parse($last->cut_on->toDateString(), $today->getTimezone())->addDay()
            : $today;
        // Purchases without interest that no cut has billed yet do not generate any.
        $average = max(($debt->isCreditCard() ? $this->_average->owed($account, $from, $today) : $owed) - $unbilled, 0);
        $estimate = $this->_interest->estimate($average, (string) $debt->ordinary_rate, $days);

        return ['days' => $days, 'average_cents' => $average, 'interest_cents' => $estimate->interestCents, 'vat_cents' => $estimate->vatCents];
    }

    private function installmentDays(Debt $debt): int
    {
        $next = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('debt_id', $debt->id)->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->whereNotNull('recurrence')->orderBy('due_on')->first(['id', 'recurrence']);

        return $next?->recurrence?->days() ?? self::CARD_PERIOD_DAYS;
    }
}
