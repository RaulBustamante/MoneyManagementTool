<?php

namespace App\Services\Plan;

use App\Enums\ScheduledPaymentStatus;
use App\Enums\TransactionType;
use App\Models\CardStatement;
use App\Models\Category;
use App\Models\EssentialBudget;
use App\Models\Ledger;
use App\Models\PaymentLink;
use App\Models\Posting;
use App\Models\ScheduledPayment;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Balances\CategorySpendingService;
use App\Services\Fx\FxService;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * What one day of essential life costs (RN-16): essential categories of the last four weeks, plus the
 * daily share of essential payments, debt minimums and payroll deductions. Until there are four weeks,
 * the essential week of the Foto de hoy stands in for the categories.
 */
final class EssentialCost
{
    private const WINDOW_DAYS = 28;

    /** A card without a newer statement than this has no known minimum. */
    private const STATEMENT_DAYS = 45;

    private const SCALE = 10;

    public function __construct(
        private readonly FxService $_fx,
    ) {}

    /**
     * @return array{cents: string, is_estimate: bool} exact cents: only the days are truncated, at the end
     */
    public function daily(Ledger $ledger, CarbonImmutable $today): array
    {
        $from = $today->subDays(self::WINDOW_DAYS - 1)->toDateString();
        $hasHistory = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->valid()
            ->where('ledger_id', $ledger->id)->where('type', TransactionType::Expense->value)
            ->where('occurred_on', '<=', $from.' 23:59:59')->exists();
        $living = $hasHistory
            ? bcdiv((string) $this->spent($ledger->id, $from, $today->toDateString()), (string) self::WINDOW_DAYS, self::SCALE)
            : bcdiv((string) $this->budgeted($ledger, $today), '7', self::SCALE);

        return [
            'cents' => bcadd(bcadd($living, $this->committed($ledger, $today), self::SCALE), $this->cardMinimums($ledger, $today), self::SCALE),
            'is_estimate' => ! $hasHistory,
        ];
    }

    /** Payments of the agenda are left out: their daily share is added on its own (RN-01). */
    private function spent(int $ledgerId, string $from, string $to): int
    {
        return (int) Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereIn('postings.category_id', Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->select('id')->where('ledger_id', $ledgerId)->where('essential', true))
            ->where('t.type', TransactionType::Expense->value)
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', [$from, $to.' 23:59:59'])
            ->whereNotIn('t.id', PaymentLink::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
                ->join('scheduled_payments as sp', 'sp.id', '=', 'payment_links.scheduled_payment_id')
                ->where('payment_links.ledger_id', $ledgerId)->whereNotNull('sp.recurrence')
                ->select('payment_links.transaction_id'))
            ->selectRaw('SUM('.CategorySpendingService::MONTHLY_SHARE.') AS cents')
            ->value('cents');
    }

    private function budgeted(Ledger $ledger, CarbonImmutable $today): int
    {
        return (int) EssentialBudget::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)->get(['weekly_cents', 'currency'])
            ->sum(fn (EssentialBudget $budget): int => $this->inMxn($budget->weekly_cents, $budget->currency, $ledger, $today));
    }

    /** One payment of each series: the next one that is still open. */
    private function committed(Ledger $ledger, CarbonImmutable $today): string
    {
        return ScheduledPayment::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->where('status', '!=', ScheduledPaymentStatus::Paid->value)
            ->whereNotNull('recurrence')
            ->where(fn ($query) => $query->where('essential', true)->orWhere('payroll_deducted', true))
            ->orderBy('due_on')->orderBy('id')
            ->get(['id', 'series_uuid', 'amount_cents', 'currency', 'recurrence'])
            ->unique(fn (ScheduledPayment $payment): string => $payment->series_uuid ?? "payment-{$payment->id}")
            ->reduce(fn (string $total, ScheduledPayment $payment): string => bcadd(
                $total,
                $payment->recurrence->perDay($this->inMxn($payment->amount_cents, $payment->currency, $ledger, $today)),
                self::SCALE,
            ), '0');
    }

    private function cardMinimums(Ledger $ledger, CarbonImmutable $today): string
    {
        $cents = (int) CardStatement::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $ledger->id)
            ->whereDate('cut_on', '>=', $today->subDays(self::STATEMENT_DAYS)->toDateString())
            ->orderByDesc('cut_on')->orderByDesc('id')
            ->get(['debt_id', 'minimum_payment_cents', 'currency'])
            ->unique('debt_id')
            ->sum(fn (CardStatement $statement): int => $this->inMxn($statement->minimum_payment_cents ?? 0, $statement->currency, $ledger, $today));

        return bcdiv(bcmul((string) $cents, '12'), '365', self::SCALE);
    }

    private function inMxn(int $cents, string $currency, Ledger $ledger, CarbonImmutable $today): int
    {
        if ($currency === Money::BASE_CURRENCY) {
            return $cents;
        }
        $quote = $this->_fx->quote($currency, $today->toDateString(), $ledger->ownerId());

        return $quote === null ? 0 : Money::convert($cents, $quote->rate);
    }
}
