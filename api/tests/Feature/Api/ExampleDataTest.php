<?php

use App\Enums\LedgerType;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Cycle;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Examples\ExampleDataEraser;
use App\Services\Examples\ExampleDataLoader;
use App\Services\Examples\ExamplePayday;
use App\Services\Ledgers\LedgerProvisioner;
use Carbon\CarbonImmutable;
use Tests\Support\Scenario;

beforeEach(function () {
    // Wednesday 16-dic-2026 in Tijuana: the last payday was Thursday 10 and the first one, 19-nov.
    $this->travelTo('2026-12-16 18:00:00');
    $this->user = User::factory()->create(['timezone' => 'America/Tijuana']);
    $this->user->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
    app(LedgerProvisioner::class)->provision($this->user);
    $this->ledger = fn (LedgerType $type = LedgerType::Personal): Ledger => Ledger::query()->withoutGlobalScopes()
        ->where('user_id', $this->user->id)->where('type', $type)->firstOrFail();
    $this->transactions = fn (User $user): int => Transaction::query()->withoutGlobalScopes()
        ->whereIn('ledger_id', Ledger::query()->withoutGlobalScopes()->withTrashed()->where('user_id', $user->id)->select('id'))->count();
});

it('lives four example weeks through the same services as the app (4.1)', function () {
    app(ExampleDataLoader::class)->load($this->user);

    $personal = ($this->ledger)();
    $closes = Cycle::query()->withoutGlobalScopes()->closed()->where('ledger_id', $personal->id)->orderBy('started_on')->get();
    expect($closes->map(fn (Cycle $cycle): array => [$cycle->snapshot['from'], $cycle->snapshot['to'], $cycle->snapshot['unplanned_cents']])->all())->toBe([
        ['2026-11-12', '2026-11-18', 47500], // the first one starts on the payday before, but was lived from the 16
        ['2026-11-19', '2026-11-25', 169500],
        ['2026-11-26', '2026-12-02', 102000],
        ['2026-12-03', '2026-12-09', 88000],
    ])
        ->and($closes->pluck('adjustment')->all())->toBe(array_column(ExamplePayday::ADJUSTMENTS, 0))
        // Each close stamps the day it happened, not the day the example was loaded.
        ->and($closes->map(fn (Cycle $cycle): string => CarbonImmutable::parse($cycle->closed_at)->setTimezone('America/Tijuana')->toDateString())->all())
        ->toBe(['2026-11-19', '2026-11-26', '2026-12-03', '2026-12-10'])
        ->and($personal->setup_completed_at)->not->toBeNull()
        ->and(($this->ledger)(LedgerType::Business)->setup_completed_at)->not->toBeNull()
        ->and($this->user->refresh()->example_data_at)->not->toBeNull()
        ->and(CarbonImmutable::now()->toDateTimeString())->toBe('2026-12-16 18:00:00'); // the clock is back where it was
});

it('compares the last two closed weeks with the first two, per week and by day (4.3)', function () {
    app(ExampleDataLoader::class)->load($this->user);
    $personal = ($this->ledger)();

    $overview = signInWithSecondFactor($this->user)->getJson("/api/ledgers/{$personal->id}/overview")->assertOk();
    // 475 in 3 days and 1,695 in 7: 2,170 in 10 days, 1,519 a week. Then 1,900 in 14 days, 950 a week.
    expect($overview->json('data.baseline'))->toBe([
        'closed_weeks' => 4, 'weeks' => 2, 'goal_percent' => -30,
        'start' => ['unplanned_cents' => 151900, 'interest_cents' => 0],
        'recent' => ['unplanned_cents' => 95000, 'interest_cents' => 0],
        'change_percent' => -37,
    ])
        ->and($overview->json('data.level.closes'))->toBe(4)
        ->and($overview->json('data.level.current'))->toBeGreaterThanOrEqual(2);

    $business = ($this->ledger)(LedgerType::Business);
    expect(signInWithSecondFactor($this->user)->getJson("/api/ledgers/{$business->id}/overview")->json('data.baseline'))->toBeNull();
});

it('waits for two closed weeks before there is a starting point', function () {
    $s = Scenario::create();
    $s->confirmTwoFactor();
    $overview = signInWithSecondFactor($s->user)->getJson("/api/ledgers/{$s->personal->id}/overview")->assertOk();

    expect($overview->json('data.baseline'))->toBe([
        'closed_weeks' => 0, 'weeks' => 2, 'goal_percent' => -30, 'start' => null, 'recent' => null, 'change_percent' => null,
    ]);
});

it('loads and erases from the app, and says so in /me', function () {
    $api = signInWithSecondFactor($this->user);
    $api->getJson('/api/me')->assertJsonPath('data.example_data', false);

    $api->postJson('/api/example-data')->assertCreated();
    $api->getJson('/api/me')->assertJsonPath('data.example_data', true);
    $api->postJson('/api/example-data')->assertUnprocessable()->assertJsonPath('message', 'Los datos de ejemplo solo se cargan en una cuenta vacía.');

    $old = ($this->ledger)()->id;
    $api->deleteJson('/api/example-data')->assertOk();
    $api->getJson('/api/me')->assertJsonPath('data.example_data', false);
    $fresh = ($this->ledger)();
    expect($fresh->id)->not->toBe($old)
        ->and($fresh->setup_completed_at)->toBeNull()
        ->and(Ledger::query()->withoutGlobalScopes()->withTrashed()->whereKey($old)->exists())->toBeFalse()
        ->and(($this->transactions)($this->user))->toBe(0)
        ->and(Account::query()->withoutGlobalScopes()->where('ledger_id', $fresh->id)->whereNull('system_key')->exists())->toBeFalse()
        ->and(AuditLog::query()->where('user_id', $this->user->id)->where('action', 'example_data_erased')->exists())->toBeTrue();

    // Empty again: the example can be seen once more.
    $api->postJson('/api/example-data')->assertCreated();
});

it('never goes into an account that is already in use', function () {
    $s = Scenario::create();
    $s->confirmTwoFactor();

    signInWithSecondFactor($s->user)->postJson('/api/example-data')->assertUnprocessable();
    expect($s->user->refresh()->example_data_at)->toBeNull();
});

it('erases nothing that is not example data, and nothing of anybody else', function () {
    $other = Scenario::create();
    $other->confirmTwoFactor();
    $other->opening($other->checking, 400000);
    $before = ($this->transactions)($other->user);

    signInWithSecondFactor($other->user)->deleteJson('/api/example-data')->assertUnprocessable()
        ->assertJsonPath('message', 'Solo se pueden borrar así los datos de ejemplo.');

    app(ExampleDataLoader::class)->load($this->user);
    app(ExampleDataEraser::class)->erase($this->user->refresh());

    expect(($this->transactions)($other->user))->toBe($before)
        ->and(Ledger::query()->withoutGlobalScopes()->where('user_id', $other->user->id)->count())->toBe(2)
        ->and($before)->toBeGreaterThan(0);
});

it('can be loaded and erased from the server', function () {
    $this->artisan('solvencia:example-data', ['user' => $this->user->id])->assertSuccessful();
    expect($this->user->refresh()->example_data_at)->not->toBeNull();

    $this->artisan('solvencia:example-data', ['user' => $this->user->id, '--erase' => true])->assertSuccessful();
    $this->artisan('solvencia:example-data', ['user' => $this->user->id, '--erase' => true])->assertFailed();
    $this->artisan('solvencia:example-data', ['user' => 999999])->assertFailed();
    expect($this->user->refresh()->example_data_at)->toBeNull();
});
