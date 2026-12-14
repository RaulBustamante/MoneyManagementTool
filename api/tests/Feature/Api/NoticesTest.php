<?php

use App\Contracts\PushGateway;
use App\Enums\PushOutcome;
use App\Mail\NoticeMail;
use App\Models\PushSubscription;
use App\Models\ScheduledPayment;
use App\Models\Transaction;
use App\Models\WishItem;
use App\Services\Notices\Notice;
use App\Services\Notices\WebPushGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Minishlink\WebPush\VAPID;
use Tests\Support\FakePush;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

/** What a browser hands over, with keys of the right shape. */
function browserDevice(string $id = 'phone'): array
{
    return [
        'endpoint' => "https://web.push.apple.com/{$id}",
        'keys' => ['p256dh' => VAPID::createVapidKeys()['publicKey'], 'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=')],
    ];
}

beforeEach(function () {
    $this->push = new FakePush;
    $this->app->instance(PushGateway::class, $this->push);
    $this->travelTo('2026-12-14 12:00:00'); // Monday
    $this->s = Scenario::create();
    $this->s->user->update(['timezone' => 'America/Tijuana', 'daily_reminder' => false]);
    $this->s->personal->update(['setup_completed_at' => now()]);
    $this->week = new WeekFlow($this->s);
    $this->api = fn () => signInWithSecondFactor($this->s->user);
    $this->accept = fn (string $id = 'phone') => ($this->api)()->postJson('/api/push-subscriptions', browserDevice($id))->assertCreated();
    // The hour of Tijuana in December is UTC-8.
    $this->at = function (string $localTime): array {
        $this->push->sent = [];
        $this->travelTo(CarbonImmutable::parse($localTime, 'America/Tijuana')->utc());
        Artisan::call('solvencia:send-notices');

        return $this->push->titles();
    };
});

it('keeps the address of a device encrypted and once (AVI-01, D-07)', function () {
    $device = browserDevice();
    ($this->api)()->postJson('/api/push-subscriptions', $device)->assertCreated();
    ($this->api)()->postJson('/api/push-subscriptions', $device)->assertCreated();

    expect(PushSubscription::query()->count())->toBe(1)
        ->and(PushSubscription::query()->first()->endpoint)->toBe($device['endpoint'])
        ->and(DB::table('push_subscriptions')->value('endpoint'))->not->toContain('apple');

    ($this->api)()->deleteJson('/api/push-subscriptions', ['endpoint' => $device['endpoint']])->assertNoContent();
    expect(PushSubscription::query()->count())->toBe(0);
});

it('gives a device to whoever accepted notices on it last, and only its owner removes it', function () {
    $other = Scenario::create();
    $other->confirmTwoFactor();
    $device = browserDevice();
    ($this->api)()->postJson('/api/push-subscriptions', $device)->assertCreated();
    signInWithSecondFactor($other->user)->deleteJson('/api/push-subscriptions', ['endpoint' => $device['endpoint']])->assertNoContent();
    expect(PushSubscription::query()->value('user_id'))->toBe($this->s->user->id);

    signInWithSecondFactor($other->user)->postJson('/api/push-subscriptions', $device)->assertCreated();
    expect(PushSubscription::query()->pluck('user_id')->all())->toBe([$other->user->id]);
});

it('only accepts the address of a known notice service', function (string $endpoint) {
    ($this->api)()->postJson('/api/push-subscriptions', [...browserDevice(), 'endpoint' => $endpoint])
        ->assertUnprocessable()->assertJsonPath('errors.endpoint.0', 'Este navegador usa un servicio de avisos que no reconozco.');
})->with([
    'http://web.push.apple.com/a', 'https://127.0.0.1/a', 'https://localhost/a', 'https://web.push.apple.com.example.com/a',
    'https://web.push.apple.com:8443/a', 'https://someone@web.push.apple.com/a', 'https://example.com/fcm.googleapis.com',
]);

it('says the day before and the day after a payment is due, once each (TC-030, AVI-01)', function () {
    ($this->accept)();
    $this->s->scheduled(65000, '2026-12-16');
    $this->s->scheduled(99900, '2026-12-16', ['payroll_deducted' => true]);

    expect(($this->at)('2026-12-15 08:55'))->toBe([])
        ->and(($this->at)('2026-12-15 09:00'))->toBe(['Mañana vence un pago'])
        ->and(($this->at)('2026-12-15 09:05'))->toBe([])
        ->and(($this->at)('2026-12-16 12:00'))->toBe([])
        ->and(($this->at)('2026-12-17 23:00'))->toBe([]);
    expect(($this->at)('2026-12-17 10:00'))->toContain('Ayer venció un pago')
        ->and($this->push->sent[0]['notice']->path)->toBe('/compromisos');
});

it('counts several payments in one notice and forgets the ones already paid', function () {
    ($this->accept)();
    $this->s->opening($this->s->checking, 500000);
    $this->s->scheduled(65000, '2026-12-16');
    $this->s->scheduled(45000, '2026-12-16');
    expect(($this->at)('2026-12-15 09:00'))->toBe(['Mañana vencen 2 pagos']);

    ScheduledPayment::query()->withoutGlobalScopes()->update(['status' => 'paid']);
    expect(($this->at)('2026-12-17 09:00'))->not->toContain('Ayer vencieron 2 pagos');
});

it('asks to give the pay a destination on payday until it is registered (TC-055, AVI-02)', function () {
    ($this->accept)();
    expect(($this->at)('2026-12-16 10:00'))->toBe([])
        ->and(($this->at)('2026-12-17 09:00'))->toBe(['Hoy cobras: dale destino'])
        ->and(($this->at)('2026-12-17 09:05'))->toBe([]);

    $this->travelTo('2026-12-24 15:30:00');
    $this->week->post('pay-deposits', ['net_cents' => 785000])->assertCreated();
    expect(($this->at)('2026-12-24 09:00'))->toBe([]);
});

it('reminds of the close in the evening, only while a week is waiting (AVI-02)', function () {
    ($this->accept)();
    $this->s->opening($this->s->checking, 300000, '2026-12-14');
    $this->week->depositOn('2026-12-17');

    expect(($this->at)('2026-12-17 18:55'))->toBe([])
        ->and(($this->at)('2026-12-17 19:00'))->toBe(['Cierra tu semana 51'])
        ->and(($this->at)('2026-12-18 19:00'))->toBe([]);
});

it('asks about the day at the chosen hour, only if nothing was recorded (AVI-03)', function () {
    ($this->accept)();
    ($this->api)()->patchJson('/api/notices', ['daily_reminder' => true, 'daily_reminder_at' => '20:30'])
        ->assertOk()->assertJsonPath('data.daily_reminder_at', '20:30');
    ($this->api)()->patchJson('/api/notices', ['daily_reminder_at' => '23:00'])->assertUnprocessable();

    expect(($this->at)('2026-12-14 20:25'))->toBe([])
        ->and(($this->at)('2026-12-14 20:30'))->toBe(['¿Gastaste algo hoy?']);

    $this->travelTo(CarbonImmutable::parse('2026-12-15 13:00', 'America/Tijuana')->utc());
    $this->week->spend('Café', 5500, '2026-12-15');
    expect(Transaction::query()->withoutGlobalScopes()->count())->toBe(1)
        ->and(($this->at)('2026-12-15 20:30'))->toBe([])
        ->and(($this->at)('2026-12-16 20:30'))->toBe(['¿Gastaste algo hoy?']);
});

it('says when the 24 hours are over (AVI-04)', function () {
    ($this->accept)();
    $this->travelTo(CarbonImmutable::parse('2026-12-14 11:00', 'America/Tijuana')->utc());
    $id = $this->week->post('wish-items', ['description' => 'Tenis', 'amount_cents' => 120000])->assertCreated()->json('data.id');

    expect(($this->at)('2026-12-15 10:55'))->toBe([])
        ->and(($this->at)('2026-12-15 11:00'))->toBe(['Ya pasaron tus 24 horas'])
        ->and(($this->at)('2026-12-15 11:05'))->toBe([]);
    expect(WishItem::query()->withoutGlobalScopes()->find($id)->decided_at)->toBeNull();
});

it('never says an amount, what it is or who is owed', function () {
    ($this->accept)();
    $this->s->scheduled(65000, '2026-12-16', ['name' => 'Tarjeta de ejemplo']);
    $this->week->post('wish-items', ['description' => 'Tenis', 'amount_cents' => 120000])->assertCreated();
    ($this->at)('2026-12-15 10:00');

    $spoken = json_encode(array_map(fn (array $sent): array => $sent['notice']->toPayload(), $this->push->sent), JSON_UNESCAPED_UNICODE);
    expect($this->push->sent)->toHaveCount(2)
        ->and($spoken)->not->toContain('$')->not->toContain('650')->not->toContain('ejemplo')->not->toContain('Tenis');
});

it('forgets a device that left and tries again when the service fails', function () {
    ($this->accept)();
    $this->s->scheduled(65000, '2026-12-16');
    $this->push->outcome = PushOutcome::Failed;
    expect(($this->at)('2026-12-15 09:00'))->toHaveCount(1)
        ->and(($this->at)('2026-12-15 09:05'))->toHaveCount(1);

    $this->push->outcome = PushOutcome::Gone;
    ($this->at)('2026-12-15 09:10');
    expect(PushSubscription::query()->count())->toBe(0)
        ->and(DB::table('sent_notices')->count())->toBe(0);
});

it('writes an email when there is no device, only if the person asked for it (AVI-05)', function () {
    Mail::fake();
    config(['solvencia.notices.email' => true]);
    $this->s->scheduled(65000, '2026-12-16');
    ($this->at)('2026-12-15 09:00');
    Mail::assertNothingSent();

    ($this->api)()->patchJson('/api/notices', ['notices_by_email' => true])->assertOk()->assertJsonPath('data.email_available', true);
    ($this->at)('2026-12-15 09:05');
    ($this->at)('2026-12-15 09:10');
    Mail::assertSent(NoticeMail::class, 1);
    Mail::assertSent(NoticeMail::class, fn (NoticeMail $mail): bool => $mail->hasTo($this->s->user->email) && $mail->notice->path === '/compromisos');
});

it('says the same in the email, with the link that opens the screen', function () {
    $mail = new NoticeMail(new Notice('due:2026-12-16', 'Mañana vence un pago', 'Déjalo listo hoy.', '/compromisos'));

    $mail->assertHasSubject('Mañana vence un pago');
    $mail->assertSeeInText('Déjalo listo hoy.');
    $mail->assertSeeInText(rtrim(config('app.url'), '/').'/compromisos');
});

it('sends a sample on demand and says whether it arrived', function () {
    ($this->api)()->postJson('/api/notices/sample')->assertOk()->assertJsonPath('data.delivered', false);
    ($this->accept)();
    $this->s->user->unsetRelation('pushSubscriptions'); // another request reads its devices again
    ($this->api)()->postJson('/api/notices/sample')->assertOk()->assertJsonPath('data.delivered', true);
    expect($this->push->titles())->toBe(['Así llegan tus avisos']);
});

it('does not offer notices without keys', function () {
    $this->app->instance(PushGateway::class, new WebPushGateway(['subject' => null, 'public_key' => null, 'private_key' => null]));
    ($this->api)()->getJson('/api/notices')->assertOk()->assertJsonPath('data.push_key', null);
});

it('gives the app the public key and never the private one', function () {
    $keys = VAPID::createVapidKeys();
    config(['solvencia.push' => ['subject' => 'https://example.com', 'public_key' => $keys['publicKey'], 'private_key' => $keys['privateKey']]]);
    $this->app->instance(PushGateway::class, new WebPushGateway(config('solvencia.push')));
    $answer = ($this->api)()->getJson('/api/notices')->assertOk()->assertJsonPath('data.push_key', $keys['publicKey']);
    expect($answer->getContent())->not->toContain($keys['privateKey']);
});

it('creates the keys once and never prints them', function () {
    $folder = sys_get_temp_dir();
    $file = 'solvencia-push-keys-'.getmypid().'.env';
    file_put_contents("{$folder}/{$file}", "APP_NAME=Solvencia\nVAPID_PUBLIC_KEY=\nVAPID_PRIVATE_KEY=\n");
    $previous = [$this->app->environmentPath(), $this->app->environmentFile()];
    $this->app->useEnvironmentPath($folder)->loadEnvironmentFrom($file);

    try {
        Artisan::call('solvencia:push-keys');
        $shown = Artisan::output();
        $written = file_get_contents("{$folder}/{$file}");
        Artisan::call('solvencia:push-keys');
        $after = file_get_contents("{$folder}/{$file}");
    } finally {
        $this->app->useEnvironmentPath($previous[0])->loadEnvironmentFrom($previous[1]);
        unlink("{$folder}/{$file}");
    }

    preg_match('/^VAPID_PRIVATE_KEY=(\S+)$/m', $written, $private);
    expect(substr_count($written, 'VAPID_PUBLIC_KEY='))->toBe(1)
        ->and($written)->toContain('APP_NAME=Solvencia')
        ->and($private[1])->toHaveLength(43)
        ->and($shown)->not->toContain($private[1])
        ->and($after)->toBe($written);
});

it('prepares a real message for the browser without network errors reaching the person', function () {
    Log::spy();
    $keys = VAPID::createVapidKeys();
    $gateway = new WebPushGateway(['subject' => 'https://example.com', 'public_key' => $keys['publicKey'], 'private_key' => $keys['privateKey']]);
    $data = browserDevice();
    $device = new PushSubscription(['endpoint' => 'https://127.0.0.1:9/nobody', 'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth']]);

    expect($gateway->send($device, new Notice('sample:1', 'Título', 'Texto', '/hoy')))->toBe(PushOutcome::Failed);
    Log::shouldHaveReceived('warning')->once()->with('A notice was not accepted.', Mockery::any()); // it was encrypted and sent
});
