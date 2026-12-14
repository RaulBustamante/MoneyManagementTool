<?php

namespace App\Services\Debts;

use App\Enums\DebtType;
use App\Models\Debt;

/**
 * Which debts are expensive (RN-17): the ones that cost more a year than the threshold. Exactly the
 * threshold is not expensive yet.
 */
final class DebtCost
{
    /**
     * Null when nobody captured its rate and it could go either way. A card is taken as expensive until
     * its CAT says otherwise, and money lent by the family as free.
     */
    public function isExpensive(Debt $debt): ?bool
    {
        $yearly = $debt->cat ?? $debt->ordinary_rate;
        if ($yearly === null) {
            return match ($debt->type) {
                DebtType::CreditCard => true,
                DebtType::Family => false,
                default => null,
            };
        }

        return bccomp((string) $yearly, (string) config('solvencia.expensive_cat'), 4) === 1;
    }
}
