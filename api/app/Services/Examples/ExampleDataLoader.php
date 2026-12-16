<?php

namespace App\Services\Examples;

use App\Enums\LedgerType;
use App\Models\Account;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Models\User;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Fills an empty account with four made-up weeks, so the app can be tried with something in it before
 * the real Foto de hoy. It goes through the same services as the app, one day after the other, so every
 * figure on screen is one the app worked out, closes included. ExampleDataEraser takes it all back.
 */
final class ExampleDataLoader
{
    /** The example happens at midday of each day, so nothing lands on a different date. */
    private const HOUR = 12;

    public function __construct(
        private readonly ExampleFoto $_foto,
        private readonly ExamplePayday $_payday,
        private readonly ExampleDays $_days,
    ) {}

    public function load(User $user): void
    {
        [$personal, $business] = $this->emptyLedgers($user);
        $calendar = ExampleCalendar::endingOn(UserClock::today($user));
        $frozen = [Carbon::getTestNow(), CarbonImmutable::getTestNow()];

        DB::transaction(function () use ($user, $personal, $business, $calendar, $frozen): void {
            try {
                $home = null;
                foreach ($calendar->days() as $day) {
                    // Records keep the moment they were made (decide_after, closed_at): it has to be that day.
                    $this->travelTo($day->setHour(self::HOUR));
                    $home ??= $this->_foto->take($personal, $business, $calendar);
                    if ($calendar->isPayday($day)) {
                        $this->_payday->live($personal, $home, $calendar->week($day), $day);
                    }
                    $this->_days->live($personal, $business, $home, $calendar, $day);
                }
            } finally {
                Carbon::setTestNow($frozen[0]);
                CarbonImmutable::setTestNow($frozen[1]);
            }
            $user->forceFill(['example_data_at' => now()])->save();
        });
    }

    /** @return array{Ledger, Ledger} */
    private function emptyLedgers(User $user): array
    {
        $ledgers = Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('user_id', $user->id)->get();
        $ids = $ledgers->modelKeys();
        $used = Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereIn('ledger_id', $ids)->exists()
            || Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereIn('ledger_id', $ids)->whereNull('system_key')->exists()
            || $ledgers->contains(fn (Ledger $ledger): bool => $ledger->setup_completed_at !== null);
        $personal = $ledgers->firstWhere('type', LedgerType::Personal);
        $business = $ledgers->firstWhere('type', LedgerType::Business);
        if ($used || $user->example_data_at !== null || $personal === null || $business === null) {
            throw new \DomainException('Example data only goes into an empty account.');
        }

        return [$personal, $business];
    }

    private function travelTo(CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }
}
