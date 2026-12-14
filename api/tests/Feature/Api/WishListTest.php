<?php

use App\Enums\EnvelopeType;
use App\Models\WishItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->week = new WeekFlow($this->s);
    $this->s->opening($this->s->checking, 300000);
    $this->clothes = $this->s->category('Ropa');
    $this->want = fn (int $cents = 120000): int => $this->week->post('wish-items', ['description' => 'Tenis', 'amount_cents' => $cents, 'category_id' => $this->clothes->id])->assertCreated()->json('data.id');
    $this->decided = fn (): array => signInWithSecondFactor($this->s->user)->getJson("{$this->week->url}/wish-items")->assertOk()->json('data');
});

it('gives a purchase 24 hours without touching the free amount (TC-062, ALC-02)', function () {
    ($this->want)();

    expect($this->week->overview('wishes'))->toHaveCount(1)
        ->and($this->week->overview('wishes.0'))->toMatchArray([
            'description' => 'Tenis', 'amount_cents' => 120000, 'category_id' => $this->clothes->id, 'decide_after' => '2026-12-15T18:00:00+00:00', 'decision' => null,
        ])
        ->and($this->week->overview('free.free_cents'))->toBe(300000)
        ->and(DB::table('wish_items')->value('description'))->not->toContain('Tenis'); // D-07
});

it('buys it by recording the expense, once (ALC-03)', function () {
    $id = ($this->want)();
    $data = ['account_id' => $this->s->checking->id, 'category_id' => $this->clothes->id, 'amount_cents' => 110000, 'wish_item_id' => $id, 'client_uuid' => (string) Str::uuid()];
    $this->week->post('expenses', $data)->assertCreated();
    $this->week->post('expenses', $data)->assertCreated(); // a retry

    expect($this->week->overview('wishes'))->toBe([])
        ->and($this->week->overview('free.free_cents'))->toBe(190000)
        ->and(($this->decided)()[0])->toMatchArray(['id' => $id, 'decision' => 'bought', 'decided_at' => '2026-12-14T18:00:00+00:00']);
    $this->week->post('expenses', [...$data, 'client_uuid' => (string) Str::uuid()])->assertUnprocessable()->assertJsonPath('message', 'Eso ya lo decidiste.');
    expect($this->week->overview('free.free_cents'))->toBe(190000);
});

it('discards it or sets its money aside, at most what is free (ALC-03, RN-12)', function () {
    $first = ($this->want)();
    $this->week->post("wish-items/{$first}/decide", ['decision' => 'discarded'])->assertOk();
    $this->week->post("wish-items/{$first}/decide", ['decision' => 'discarded'])->assertOk();

    $trip = $this->s->envelope('Viaje', EnvelopeType::Goal);
    $second = ($this->want)(500000);
    $this->week->post("wish-items/{$second}/decide", ['decision' => 'set_aside'])->assertUnprocessable()->assertJsonValidationErrors('envelope_id');
    $this->week->post("wish-items/{$second}/decide", ['decision' => 'bought'])->assertUnprocessable();
    $this->week->post("wish-items/{$second}/decide", ['decision' => 'set_aside', 'envelope_id' => $trip->id])->assertOk()->assertJsonPath('data.moved_cents', 300000);
    expect($this->week->overview('free.free_cents'))->toBe(0)
        ->and(array_column(($this->decided)(), 'decision', 'id'))->toEqual([$second => 'set_aside', $first => 'discarded']);

    // Nothing free: it stays on the list instead of pretending.
    $third = ($this->want)();
    $this->week->post("wish-items/{$third}/decide", ['decision' => 'set_aside', 'envelope_id' => $trip->id])->assertUnprocessable()->assertJsonPath('message', 'Hoy no tienes dinero libre para apartar.');
    expect(WishItem::query()->withoutGlobalScopes()->find($third)->decided_at)->toBeNull();
});
