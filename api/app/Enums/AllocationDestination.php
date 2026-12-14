<?php

namespace App\Enums;

/**
 * Where a share of the pay goes (RN-14), in the order it is shown. What is left of the rounding stays
 * with the last one that has a share.
 */
enum AllocationDestination: string
{
    case DebtExtra = 'debt_extra';
    case ReserveTransfer = 'reserve_transfer';
    case WeeklyCap = 'weekly_cap';
    case Charity = 'charity';
    case KeepFree = 'keep_free';

    /** A cap and what is kept for the unexpected are still free money (RN-11). */
    public function leavesFree(): bool
    {
        return $this !== self::WeeklyCap && $this !== self::KeepFree;
    }
}
