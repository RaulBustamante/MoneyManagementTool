<?php

namespace App\Services\Cycles;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Cycle;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Services\Balances\CategorySpendingService;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Figures of a week, always from its movements (RN-19, TC-024). A debt payment counts by what lowered
 * the debt, so interest, VAT and insurance stay out of it.
 */
final class WeekFiguresService
{
    public function __construct(
        private readonly CategorySpendingService $_spending,
    ) {}

    public function between(int $ledgerId, string $from, string $to): WeekFigures
    {
        return $this->of($ledgerId, fn (Builder $query) => $query->whereNull('t.voided_at')->whereBetween('t.occurred_on', [$from, $to.' 23:59:59']));
    }

    /**
     * What changed in weeks already closed since the last close (TC-027): movements recorded late now
     * count and those voided after it no longer do. An amount is never edited in place (RN-18), so
     * nothing else can move.
     */
    public function changedSince(int $ledgerId, Cycle $lastClosed): WeekFigures
    {
        $through = $lastClosed->snapshot['to'].' 23:59:59';
        $lastId = $lastClosed->snapshot['last_transaction_id'];
        $added = $this->of($ledgerId, fn (Builder $query) => $query
            ->where('t.occurred_on', '<=', $through)->where('t.id', '>', $lastId)->whereNull('t.voided_at'));
        $removed = $this->of($ledgerId, fn (Builder $query) => $query
            ->where('t.occurred_on', '<=', $through)->where('t.id', '<=', $lastId)->where('t.voided_at', '>', $lastClosed->closed_at));

        return $added->minus($removed);
    }

    /**
     * @param  Closure(Builder<Posting>): mixed  $which  the transactions that count, aliased as "t"
     */
    private function of(int $ledgerId, Closure $which): WeekFigures
    {
        $spending = $this->_spending->sumOf($ledgerId, $which);
        $payments = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('accounts as a', 'a.id', '=', 'postings.account_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereIn('a.type', [AccountType::CreditCard->value, AccountType::Loan->value])
            ->whereIn('t.type', [TransactionType::DebtPayment->value, TransactionType::Income->value]) // a pay brings payroll deductions
            ->where('postings.amount_mxn_cents', '>', 0);
        $which($payments);

        return new WeekFigures($spending['total_cents'], $spending['unplanned_cents'], (int) $payments->sum('postings.amount_mxn_cents'));
    }
}
