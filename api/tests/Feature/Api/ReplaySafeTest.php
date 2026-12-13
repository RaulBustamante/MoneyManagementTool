<?php

use App\Http\Middleware\ReplaySafe;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->s->confirmTwoFactor();
    $this->s->opening($this->s->checking, 200000);
    $this->url = "/api/ledgers/{$this->s->personal->id}";
    $this->api = signInWithSecondFactor($this->s->user);
    $this->overview = fn (): array => $this->api->getJson("{$this->url}/overview")->assertOk()->json('data');
});

it('opens an account once even when the answer was lost and the phone sends it again (RN-01)', function () {
    $key = [ReplaySafe::HEADER => (string) Str::uuid()];
    $account = ['type' => 'debit', 'name' => 'Nómina', 'for_living' => true, 'balance_cents' => 100000];

    $first = $this->api->postJson("{$this->url}/accounts", $account, $key)->assertCreated()->json('data.id');
    $again = $this->api->postJson("{$this->url}/accounts", $account, $key)->assertCreated()->json('data.id');

    expect($again)->toBe($first)->and(($this->overview)()['free']['free_cents'])->toBe(300000);
});

it('sets money aside and gives it back once per intention (RN-12)', function () {
    $envelope = $this->api->postJson("{$this->url}/envelopes", ['name' => 'Regalos'])->assertCreated()->json('data.id');
    $reserve = [ReplaySafe::HEADER => (string) Str::uuid()];
    foreach ([1, 2] as $attempt) {
        $this->api->postJson("{$this->url}/envelopes/{$envelope}/reserve", ['amount_cents' => 50000], $reserve)->assertOk()->assertJsonPath('data.moved_cents', 50000);
    }
    expect(($this->overview)()['free']['free_cents'])->toBe(150000);

    $release = [ReplaySafe::HEADER => $reserve[ReplaySafe::HEADER]]; // another path is another intention
    foreach ([1, 2] as $attempt) {
        $this->api->postJson("{$this->url}/envelopes/{$envelope}/release", ['amount_cents' => 20000], $release)->assertOk()->assertJsonPath('data.moved_cents', 20000);
    }
    expect(($this->overview)()['free']['free_cents'])->toBe(170000);
});

it('warns when the same key brings other data, and lets a rejected write be fixed', function () {
    $key = [ReplaySafe::HEADER => (string) Str::uuid()];
    $account = ['type' => 'debit', 'name' => 'Nómina', 'balance_cents' => 100000];

    $this->api->postJson("{$this->url}/accounts", [...$account, 'name' => ''], $key)->assertUnprocessable();
    $this->api->postJson("{$this->url}/accounts", $account, $key)->assertCreated();
    $this->api->postJson("{$this->url}/accounts", [...$account, 'balance_cents' => 90000], $key)
        ->assertConflict()->assertJsonPath('code', 'already_recorded');
});

it('keeps the keys of each person apart (NFR-05)', function () {
    $key = [ReplaySafe::HEADER => (string) Str::uuid()];
    $account = ['type' => 'debit', 'name' => 'Nómina', 'balance_cents' => 100000];
    $mine = $this->api->postJson("{$this->url}/accounts", $account, $key)->assertCreated()->json('data.id');

    $other = Scenario::create();
    $other->confirmTwoFactor();
    signInWithSecondFactor($other->user)->postJson("{$this->url}/accounts", $account, $key)->assertNotFound();
    $theirs = signInWithSecondFactor($other->user)->postJson("/api/ledgers/{$other->personal->id}/accounts", $account, $key)->assertCreated()->json('data.id');

    expect($theirs)->not->toBe($mine);
});
