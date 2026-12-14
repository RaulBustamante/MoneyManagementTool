<?php

namespace App\Services\Cycles;

use App\Enums\ScheduledPaymentStatus;
use App\Enums\TransactionType;
use App\Models\CardStatement;
use App\Models\Debt;
use App\Models\Posting;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\CategorySpendingService;
use App\Services\Cards\StatementCoverage;
use App\Services\Debts\DebtCost;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The three questions of the close, already answered with the movements of the week (CIE-01). What each
 * one found is kept as ids and amounts; WeekLabels puts the names back when the week is read (D-07).
 */
final class WeekQuestionsService
{
    /** Enough to find the statement before the one that came due in the week. */
    private const STATEMENTS_BACK_DAYS = 70;

    public function __construct(
        private readonly CategorySpendingService $_spending,
        private readonly StatementCoverage $_coverage,
        private readonly DebtCost $_cost,
    ) {}

    /**
     * @return array{paid: array<string, mixed>, caps: array<string, mixed>, debt: array<string, mixed>}
     */
    public function answer(int $ledgerId, EndedWeek $week): array
    {
        return [
            'paid' => $this->paid($ledgerId, $week),
            'caps' => $this->caps($ledgerId, $week),
            'debt' => $this->newDebt($ledgerId, $week),
        ];
    }

    /**
     * Everything that came due until the payday that ended the week (RN-09), plus what was already late.
     * Payroll deductions pay themselves (RN-06).
     *
     * @return array{ok: bool, due: int, items: list<array{id: int, cents: int, currency: string}>}
     */
    private function paid(int $ledgerId, EndedWeek $week): array
    {
        $due = ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)
            ->where('payroll_deducted', false)
            ->whereNull('superseded_by_statement_id')
            ->whereDate('due_on', '<=', $week->payday())
            ->where(fn ($query) => $query->whereDate('due_on', '>=', $week->dueFrom())->orWhere('status', '!=', ScheduledPaymentStatus::Paid->value))
            ->orderBy('due_on')->orderBy('id')
            ->get(['id', 'amount_cents', 'paid_cents', 'currency', 'status']);
        $items = $due->filter(fn (ScheduledPayment $payment): bool => $payment->status !== ScheduledPaymentStatus::Paid)
            ->map(fn (ScheduledPayment $payment): array => ['id' => $payment->id, 'cents' => $payment->remainingCents(), 'currency' => $payment->currency])
            ->values()->all();

        return ['ok' => $items === [], 'due' => $due->count(), 'items' => $items];
    }

    /**
     * Null when there was no cap to respect.
     *
     * @return array{ok: bool|null, items: list<array{id: int, cents: int, currency: string}>}
     */
    private function caps(int $ledgerId, EndedWeek $week): array
    {
        $caps = $week->caps ?? $this->_spending->caps($ledgerId);
        $spent = $this->_spending->spent($ledgerId, array_keys($caps), $week->from, $week->to);
        $items = [];
        foreach ($caps as $categoryId => $cap) {
            $over = ($spent[$categoryId] ?? 0) - $cap;
            if ($over > 0) {
                $items[] = ['id' => $categoryId, 'cents' => $over, 'currency' => 'MXN'];
            }
        }

        return ['ok' => $caps === [] ? null : $items === [], 'items' => $items];
    }

    /**
     * Debt that charges interest above the threshold and did not exist before the week (RN-17): money
     * received from an expensive loan and what a card statement was short of its payment without interest.
     *
     * @return array{ok: bool, items: list<array{id: int, cents: int, currency: string}>}
     */
    private function newDebt(int $ledgerId, EndedWeek $week): array
    {
        $expensive = Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledgerId)->orderBy('id')
            ->get(['id', 'type', 'cat', 'ordinary_rate', 'currency'])
            ->filter(fn (Debt $debt): bool => $this->_cost->isExpensive($debt) === true);
        [$cards, $loans] = $expensive->partition(fn (Debt $debt): bool => $debt->isCreditCard());
        $added = $this->received($loans->pluck('id')->all(), $week) + $this->leftOnCards($cards->pluck('id')->all(), $week);

        $items = [];
        foreach ($expensive as $debt) {
            if (($added[$debt->id] ?? 0) > 0) {
                $items[] = ['id' => $debt->id, 'cents' => $added[$debt->id], 'currency' => $debt->currency];
            }
        }

        return ['ok' => $items === [], 'items' => $items];
    }

    /**
     * @param  list<int>  $debtIds
     * @return array<int, int> cents lent in the week by debt
     */
    private function received(array $debtIds, EndedWeek $week): array
    {
        if ($debtIds === []) {
            return [];
        }

        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('debts as d', 'd.account_id', '=', 'postings.account_id')
            ->whereIn('d.id', $debtIds)
            ->where('t.type', TransactionType::LoanDisbursement->value)
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', [$week->from, $week->to.' 23:59:59'])
            ->groupBy('d.id')
            ->selectRaw('d.id AS debt_id, SUM(-postings.amount_cents) AS cents')
            ->pluck('cents', 'debt_id')
            ->map(fn ($cents): int => (int) $cents)
            ->all();
    }

    /**
     * A card that was already carrying a balance only adds what grew since its statement before.
     *
     * @param  list<int>  $debtIds
     * @return array<int, int> cents by debt
     */
    private function leftOnCards(array $debtIds, EndedWeek $week): array
    {
        if ($debtIds === []) {
            return [];
        }

        $statements = CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->whereIn('debt_id', $debtIds)
            ->whereDate('due_on', '<=', $week->payday())
            ->whereDate('due_on', '>=', CarbonImmutable::parse($week->from)->subDays(self::STATEMENTS_BACK_DAYS)->toDateString())
            ->orderBy('due_on')->orderBy('id')
            ->get(['id', 'debt_id', 'cut_on', 'due_on', 'no_interest_payment_cents', 'interest_cents']);
        $shortfalls = $this->_coverage->shortfalls($statements, fn (CardStatement $statement): string => $statement->due_on->toDateString());

        return $statements->groupBy('debt_id')->map(function (Collection $own) use ($shortfalls, $week): int {
            $last = $own->last();
            if ($last->due_on->toDateString() < $week->dueFrom()) {
                return 0;
            }
            $before = $own->slice(-2, 1)->first();
            if ($before->id === $last->id) {
                // The first statement the app knows: if it charges interest, the balance was there already.
                return $last->interest_cents > 0 ? 0 : $shortfalls[$last->id];
            }

            return max($shortfalls[$last->id] - $shortfalls[$before->id], 0);
        })->all();
    }
}
