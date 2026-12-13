<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * "Today" is a calendar day in the owner's time zone, never the server's (D-16, NFR-08).
 */
final class UserClock
{
    public static function today(User $user): CarbonImmutable
    {
        return CarbonImmutable::now($user->timezone)->startOfDay();
    }
}
