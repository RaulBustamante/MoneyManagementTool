<?php

namespace App\Services\Plan;

use App\Models\Account;
use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The four numbers that say whether things are getting better (NIV-03, RN-16). Each one is null while
 * there is nothing to work it out with: no figure is better than a made-up one.
 */
final class IndicatorService
{
    private const INTEREST_DAYS = 30;

    public function __construct(
        private readonly EssentialCost $_essential,
        private readonly SavingsRate $_savings,
        private readonly InterestPaid $_interest,
    ) {}

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  array<int, array{cents: int, mxn: int}>  $balances
     * @return array{backup_days: int|null, reserve_cents: int, essential_daily_cents: int, essential_is_estimate: bool, interest_cents: int, unplanned_percent: int|null, savings_percent: int|null}
     */
    public function build(Ledger $ledger, Collection $accounts, array $balances, CarbonImmutable $today): array
    {
        $daily = $this->_essential->daily($ledger, $today);
        $reserve = (int) $accounts->filter(fn (Account $account): bool => $account->liquid && ! $account->for_living && ! $account->type->isLiability())
            ->sum(fn (Account $account): int => $balances[$account->id]['mxn'] ?? 0);

        return [
            'backup_days' => bccomp($daily['cents'], '0', 4) === 1 ? (int) bcdiv((string) max($reserve, 0), $daily['cents'], 0) : null,
            'reserve_cents' => $reserve,
            'essential_daily_cents' => (int) round((float) $daily['cents']),
            'essential_is_estimate' => $daily['is_estimate'],
            'interest_cents' => $this->_interest->between($ledger->id, $today->subDays(self::INTEREST_DAYS - 1)->toDateString(), $today->toDateString()),
            'unplanned_percent' => $this->unplannedPercent($ledger->id),
            'savings_percent' => $this->_savings->percent($ledger->id, $today),
        ];
    }

    /** Of what was spent in the last closed week. */
    private function unplannedPercent(int $ledgerId): ?int
    {
        $snapshot = Cycle::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->closed()
            ->where('ledger_id', $ledgerId)->orderByDesc('started_on')->first(['id', 'snapshot'])?->snapshot;
        $spent = $snapshot['spent_cents'] ?? 0;

        return $spent > 0 ? (int) round($snapshot['unplanned_cents'] * 100 / $spent) : null;
    }
}
