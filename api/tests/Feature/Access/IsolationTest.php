<?php

use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;

it('never returns another user\'s records (TC-033, NFR-05)', function () {
    $a = Scenario::create();
    $b = Scenario::create();
    $aPayment = $a->scheduled(10000, '2026-12-16');
    $aEnvelope = $a->envelope('Meta de A');
    $b->confirmTwoFactor();
    Sanctum::actingAs($b->user);

    foreach ([
        "/api/accounts/{$a->checking->id}",
        "/api/scheduled-payments/{$aPayment->id}",
        "/api/envelopes/{$aEnvelope->id}",
        "/api/ledgers/{$a->personal->id}/free-money",
        "/api/ledgers/{$a->personal->id}/accounts",
    ] as $uri) {
        expect($this->getJson($uri)->status())->toBeIn([403, 404]);
    }

    $this->getJson("/api/accounts/{$b->checking->id}")->assertOk()->assertJsonPath('data.id', $b->checking->id);
    expect(collect($this->getJson('/api/ledgers')->assertOk()->json('data'))->pluck('id')->sort()->values()->all())
        ->toBe(collect([$b->personal->id, $b->business->id])->sort()->values()->all());
});

it('serves the free amount of the owner\'s personal ledger only', function () {
    $s = Scenario::create();
    $s->opening($s->checking, 160000);
    $s->confirmTwoFactor();
    Sanctum::actingAs($s->user);

    $this->getJson("/api/ledgers/{$s->personal->id}/free-money")
        ->assertOk()
        ->assertJsonPath('data.free_cents', 160000)
        ->assertJsonPath('data.stale', false);
    $this->getJson("/api/ledgers/{$s->business->id}/free-money")->assertNotFound();
});
