<?php

namespace App\Services\Plan;

use App\Enums\SystemCategory;
use App\Models\Category;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;

/** Interest and its VAT paid in a span of days: the money that went to the banks for nothing. */
final class InterestPaid
{
    public function between(int $ledgerId, string $from, string $to): int
    {
        return (int) Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.ledger_id', $ledgerId)
            ->whereIn('postings.category_id', Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')
                ->where('ledger_id', $ledgerId)->whereIn('system_key', [SystemCategory::Interest->value, SystemCategory::InterestVat->value]))
            ->whereNull('t.voided_at')
            ->whereBetween('t.occurred_on', [$from, $to.' 23:59:59'])
            ->sum('postings.amount_mxn_cents');
    }
}
