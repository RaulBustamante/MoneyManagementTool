<?php

namespace App\Services\Cards;

use App\Enums\TransactionType;
use App\Models\CardStatement;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Closure;
use Illuminate\Support\Collection;

/**
 * What each statement still lacked to avoid interest: its payment without interest minus everything
 * paid to the card after the cut, whatever the plan for that date was.
 */
final class StatementCoverage
{
    /**
     * @param  Collection<int, CardStatement>  $statements
     * @param  Closure(CardStatement): string  $through  last day whose payments count for a statement
     * @return array<int, int> cents by statement id
     */
    public function shortfalls(Collection $statements, Closure $through): array
    {
        if ($statements->isEmpty()) {
            return [];
        }

        $firstCut = $statements->map(fn (CardStatement $statement): string => $statement->cut_on->toDateString())->min();
        $payments = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->join('debts as d', 'd.account_id', '=', 'postings.account_id')
            ->whereIn('d.id', $statements->pluck('debt_id')->unique()->values()->all())
            ->where('t.type', TransactionType::DebtPayment->value)
            ->whereNull('t.voided_at')
            ->where('postings.amount_cents', '>', 0)
            ->where('t.occurred_on', '>', $firstCut.' 23:59:59')
            ->get(['d.id as debt_id', 't.occurred_on as paid_on', 'postings.amount_cents']);

        return $statements->mapWithKeys(function (CardStatement $statement) use ($payments, $through): array {
            $cut = $statement->cut_on->toDateString();
            $until = $through($statement);
            $paid = $payments->filter(function (Posting $payment) use ($statement, $cut, $until): bool {
                $on = substr((string) $payment->paid_on, 0, 10);

                return (int) $payment->debt_id === (int) $statement->debt_id && $on > $cut && $on <= $until;
            })->sum('amount_cents');

            return [$statement->id => max($statement->no_interest_payment_cents - (int) $paid, 0)];
        })->all();
    }
}
