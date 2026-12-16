<?php

namespace App\Services\Fx;

use App\Models\Account;
use App\Models\FxRate;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\User;
use App\Support\UserClock;
use Carbon\CarbonImmutable;

/**
 * Keeps the official dollar rate of each day and restates the dollar accounts with it (FX-01, RN-10).
 * A rate the person typed on the same day still wins over the official one.
 */
final class OfficialFxService
{
    public const SOURCE = 'dof';

    /** Enough to get past a long weekend. */
    private const DAYS_BACK = 7;

    public function __construct(
        private readonly OfficialFxClient $_client,
        private readonly FxRevaluationService $_revaluation,
    ) {}

    /** @return string|null the day of the newest rate kept, or null when the source did not answer */
    public function refresh(CarbonImmutable $today): ?string
    {
        $rates = $this->_client->usdBetween($today->subDays(self::DAYS_BACK), $today);
        if ($rates === []) {
            return null;
        }
        foreach ($rates as $rate) {
            FxRate::query()->updateOrCreate(
                ['user_id' => null, 'currency' => 'USD', 'rate_on' => $rate['on'], 'source' => self::SOURCE],
                ['rate' => $rate['rate']],
            );
        }

        $owners = Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('user_id')
            ->whereIn('id', Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('ledger_id')->where('currency', 'USD'));
        foreach (User::query()->whereIn('id', $owners)->get() as $user) {
            $this->_revaluation->revalue($user, 'USD', UserClock::today($user)->toDateString());
        }

        return $rates[count($rates) - 1]['on'];
    }
}
