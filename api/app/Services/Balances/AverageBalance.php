<?php

namespace App\Services\Balances;

use App\Models\Account;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Average daily balance owed, the base banks charge interest on (COM-07).
 */
final class AverageBalance
{
    public function owed(Account $liability, CarbonImmutable $from, CarbonImmutable $to): int
    {
        $rows = Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.account_id', $liability->id)
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', ['0001-01-01', $to->toDateString().' 23:59:59'])
            ->groupBy('t.occurred_on')
            ->orderBy('t.occurred_on')
            ->selectRaw('t.occurred_on AS moved_on, SUM(postings.amount_cents) AS cents')
            ->toBase()->get();

        $days = (int) $from->diffInDays($to) + 1;
        $accumulated = 0; // cents times days
        foreach ($rows as $row) {
            $movedOn = CarbonImmutable::parse(substr((string) $row->moved_on, 0, 10), $to->getTimezone());
            $weight = $movedOn->lte($from) ? $days : (int) $movedOn->diffInDays($to) + 1;
            $accumulated += -(int) $row->cents * $weight;
        }

        return max(Money::divide($accumulated, $days), 0);
    }
}
