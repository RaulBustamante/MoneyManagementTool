<?php

namespace App\Services\Fx;

use App\Contracts\FxRateProvider;
use App\Models\FxRate;
use App\Support\Money;

/**
 * Each account keeps its currency; MXN values use the rate in force, with date and source (RN-10).
 */
final class FxService
{
    public function __construct(
        private readonly FxRateProvider $_provider,
    ) {}

    public function quote(string $currency, string $date, int $userId): ?FxQuote
    {
        if ($currency === Money::BASE_CURRENCY) {
            return new FxQuote($currency, '1', $date, 'base');
        }

        return $this->_provider->rateOn($currency, $date, $userId);
    }

    public function setManualRate(int $userId, string $currency, string $rate, string $on): FxRate
    {
        if ($currency === Money::BASE_CURRENCY || bccomp($rate, '0', 6) <= 0) {
            throw new \InvalidArgumentException('A rate needs a foreign currency and a positive value.');
        }

        return FxRate::query()->updateOrCreate(
            ['user_id' => $userId, 'currency' => $currency, 'rate_on' => $on, 'source' => 'manual'],
            ['rate' => $rate],
        );
    }
}
