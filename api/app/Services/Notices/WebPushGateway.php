<?php

namespace App\Services\Notices;

use App\Contracts\PushGateway;
use App\Enums\PushOutcome;
use App\Models\PushSubscription;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\ContentEncoding;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Web Push with VAPID keys (D-09): Apple, Google, Mozilla and Microsoft deliver it, and only the device
 * can read what it says.
 */
final class WebPushGateway implements PushGateway
{
    private const TIMEOUT_SECONDS = 10;

    private const KEEP_FOR_SECONDS = 43_200; // a notice of this morning is of no use tomorrow

    private ?WebPush $_sender = null;

    /** @param array{subject: string|null, public_key: string|null, private_key: string|null} $_keys */
    public function __construct(
        private readonly array $_keys,
    ) {}

    public function isAvailable(): bool
    {
        return ($this->_keys['public_key'] ?? '') !== '' && ($this->_keys['private_key'] ?? '') !== '';
    }

    public function send(PushSubscription $device, Notice $notice): PushOutcome
    {
        if (! $this->isAvailable()) {
            return PushOutcome::Failed;
        }

        try {
            $report = $this->sender()->sendOneNotification(
                new Subscription($device->endpoint, $device->public_key, $device->auth_token, ContentEncoding::aes128gcm),
                json_encode($notice->toPayload(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            );
        } catch (\Throwable $error) {
            // The message could carry the address of the device: only the kind of failure is kept.
            Log::warning('A notice could not be prepared.', ['device' => $device->id, 'error' => $error::class]);

            return PushOutcome::Failed;
        }

        if ($report->isSuccess()) {
            return PushOutcome::Delivered;
        }
        if ($report->isSubscriptionExpired()) {
            return PushOutcome::Gone;
        }
        Log::warning('A notice was not accepted.', ['device' => $device->id, 'status' => $report->getResponse()?->getStatusCode()]);

        return PushOutcome::Failed;
    }

    private function sender(): WebPush
    {
        $http = new HttpFactory;

        return $this->_sender ??= new WebPush(
            ['VAPID' => ['subject' => $this->_keys['subject'], 'publicKey' => $this->_keys['public_key'], 'privateKey' => $this->_keys['private_key']]],
            ['TTL' => self::KEEP_FOR_SECONDS, 'urgency' => 'normal'],
            new Client(['timeout' => self::TIMEOUT_SECONDS, 'connect_timeout' => self::TIMEOUT_SECONDS, 'allow_redirects' => false]),
            $http, $http,
        );
    }
}
