<?php

namespace App\Services\Notices;

use App\Contracts\PushGateway;
use App\Models\PushSubscription;
use App\Models\User;

/** What each person chose about their notices and on which devices they get them. */
final class NoticeSettings
{
    public function __construct(
        private readonly PushGateway $_push,
    ) {}

    /** @return array<string, mixed> */
    public function of(User $user): array
    {
        return [
            'push_key' => $this->_push->isAvailable() ? config('solvencia.push.public_key') : null,
            'email_available' => (bool) config('solvencia.notices.email'),
            'daily_reminder' => $user->daily_reminder,
            'daily_reminder_at' => $user->daily_reminder_at,
            'notices_by_email' => $user->notices_by_email,
        ];
    }

    /** A device belongs to whoever accepted notices on it last. */
    public function addDevice(User $user, string $endpoint, string $publicKey, string $authToken): PushSubscription
    {
        return PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashOf($endpoint)],
            ['user_id' => $user->id, 'endpoint' => $endpoint, 'public_key' => $publicKey, 'auth_token' => $authToken],
        );
    }

    public function removeDevice(User $user, string $endpoint): void
    {
        $user->pushSubscriptions()->where('endpoint_hash', PushSubscription::hashOf($endpoint))->delete();
    }
}
