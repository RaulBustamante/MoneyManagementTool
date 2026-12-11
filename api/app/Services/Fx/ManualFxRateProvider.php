<?php

namespace App\Services\Fx;

use App\Contracts\FxRateProvider;
use App\Models\FxRate;

final class ManualFxRateProvider implements FxRateProvider
{
    public function rateOn(string $currency, string $date, int $userId): ?FxQuote
    {
        $row = FxRate::query()
            ->where('currency', $currency)
            ->whereDate('rate_on', '<=', $date)
            ->where(fn ($q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
            ->orderByDesc('rate_on')
            ->orderByRaw('user_id IS NULL') // the user's own rate wins on the same day
            ->first();

        return $row === null
            ? null
            : new FxQuote($currency, (string) $row->rate, $row->rate_on->toDateString(), $row->source);
    }
}
