<?php

namespace App\Listeners;

use App\Http\Middleware\EnsureTwoFactorConfirmed;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

/**
 * Marks the session that proved the second factor (D-06). Fortify fires the challenge event before it
 * logs the user in and regenerates the session; regeneration keeps the session data.
 */
final class MarkSecondFactorPassed
{
    public function handleChallenge(ValidTwoFactorAuthenticationCodeProvided $event): void
    {
        session()->put(EnsureTwoFactorConfirmed::SESSION_KEY, now()->getTimestamp());
    }

    /**
     * Confirming TOTP also proves the device. Every other session of the user was opened with the
     * password alone, so it is closed (a stolen password stops working once the owner enrolls).
     */
    public function handleConfirmation(TwoFactorAuthenticationConfirmed $event): void
    {
        session()->put(EnsureTwoFactorConfirmed::SESSION_KEY, now()->getTimestamp());

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $event->user->getAuthIdentifier())
                ->where('id', '!=', session()->getId())
                ->delete();
        }
    }
}
