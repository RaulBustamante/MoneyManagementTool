<?php

namespace Tests\Support;

use App\Contracts\PushGateway;
use App\Enums\PushOutcome;
use App\Models\PushSubscription;
use App\Services\Notices\Notice;

/** The notice service as the tests need it: it keeps what it was given and answers what they decide. */
final class FakePush implements PushGateway
{
    public PushOutcome $outcome = PushOutcome::Delivered;

    /** @var list<array{endpoint: string, notice: Notice}> */
    public array $sent = [];

    public function isAvailable(): bool
    {
        return true;
    }

    public function send(PushSubscription $device, Notice $notice): PushOutcome
    {
        $this->sent[] = ['endpoint' => $device->endpoint, 'notice' => $notice];

        return $this->outcome;
    }

    /** @return list<string> */
    public function titles(): array
    {
        return array_map(fn (array $sent): string => $sent['notice']->title, $this->sent);
    }
}
