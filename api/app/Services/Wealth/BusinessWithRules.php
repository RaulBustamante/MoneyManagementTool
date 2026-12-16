<?php

namespace App\Services\Wealth;

use App\Enums\LedgerType;
use App\Enums\TransactionType;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Statements\IncomeStatement;
use Carbon\CarbonImmutable;

/**
 * Level 6: the business has made a profit from running it for three whole months in a row and paid its
 * owner a draw each of them, without the owner putting money in (METODO.md, NEG-05).
 */
final class BusinessWithRules
{
    public const MONTHS_IN_A_ROW = 3;

    public function __construct(
        private readonly IncomeStatement $_statement,
    ) {}

    /** Null when the person has no business: the level does not apply to them. */
    public function monthsInARow(int $userId, CarbonImmutable $today): ?int
    {
        $business = Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('user_id', $userId)->where('type', LedgerType::Business)->value('id');
        if ($business === null) {
            return null;
        }

        $start = $today->startOfMonth()->subMonths(self::MONTHS_IN_A_ROW);
        $moves = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->where('ledger_id', $business)->whereNull('voided_at')
            ->whereIn('type', [TransactionType::OwnerDraw->value, TransactionType::CapitalContribution->value])
            ->whereBetween('occurred_on', [$start->toDateString(), $today->toDateString().' 23:59:59'])
            ->get(['type', 'occurred_on']);
        $count = 0;
        // Only whole months count: the one running has not ended.
        for ($month = $today->startOfMonth()->subMonth(); $count < self::MONTHS_IN_A_ROW; $month = $month->subMonth()) {
            $key = $month->format('Y-m');
            $inMonth = $moves->filter(fn (Transaction $move): bool => $move->occurred_on->format('Y-m') === $key);
            $result = $this->_statement->totals((int) $business, $month->toDateString(), $month->endOfMonth()->toDateString());
            $paid = $inMonth->contains(fn (Transaction $move): bool => $move->type === TransactionType::OwnerDraw);
            $putIn = $inMonth->contains(fn (Transaction $move): bool => $move->type === TransactionType::CapitalContribution);
            if ($result['operating_cents'] <= 0 || ! $paid || $putIn) {
                break;
            }
            $count++;
        }

        return $count;
    }
}
