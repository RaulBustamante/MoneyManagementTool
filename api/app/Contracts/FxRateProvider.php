<?php

namespace App\Contracts;

use App\Services\Fx\FxQuote;

/**
 * Where exchange rates come from: manual in delivery 1, Banxico FIX in phase 2 (D-17, FX-01).
 */
interface FxRateProvider
{
    /**
     * The latest rate on or before the date, or null when there is none.
     */
    public function rateOn(string $currency, string $date, int $userId): ?FxQuote;
}
