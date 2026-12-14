<?php

namespace App\Contracts;

use App\Enums\PushOutcome;
use App\Models\PushSubscription;
use App\Services\Notices\Notice;

/** Sends one notice to one device (D-09). */
interface PushGateway
{
    /** Without keys in the configuration nobody can be reached, and the app does not offer notices. */
    public function isAvailable(): bool;

    public function send(PushSubscription $device, Notice $notice): PushOutcome;
}
