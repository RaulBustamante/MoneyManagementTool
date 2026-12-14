<?php

use App\Models\Cycle;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->week = new WeekFlow($this->s);
    $this->s->opening($this->s->checking, 2000000);
});

it('orders what was not planned and says how much each one weighs (TC-025, CIE-03)', function () {
    $this->week->spend('Café', 15000, '2026-12-14', planned: false);
    $this->week->spend('Comida fuera', 60000, '2026-12-13', planned: false, note: 'salí tarde');
    $this->week->spend('Comida fuera', 45000, '2026-12-14', planned: false, note: 'salí tarde');
    $this->week->spend('Casa', 25000, '2026-12-12', planned: false);
    $this->week->spend('Súper', 90000, '2026-12-12');
    $this->week->depositOn('2026-12-17');

    $review = $this->week->review();
    expect(array_column($review['pareto'], 'name'))->toBe(['Comida fuera', 'Casa', 'Café'])
        ->and(array_column($review['pareto'], 'cents'))->toBe([105000, 25000, 15000])
        ->and(array_column($review['pareto'], 'percent'))->toBe([72, 17, 10])
        ->and($review['pareto'][0])->toMatchArray(['count' => 2, 'notes' => ['salí tarde']])
        ->and(array_sum(array_column($review['pareto'], 'cents')))->toBe($review['unplanned_cents']);
});

it('counts a purchase without interest by its monthly installment (TC-025)', function () {
    $card = $this->s->card();
    $this->s->record($this->s->compose()->installmentPurchase(
        $this->s->debtAccount($card), $this->s->named('Casa'), 780000, 12, '2026-12-14', 'Lavadora', planned: false,
    ));
    $this->week->depositOn('2026-12-17');

    expect($this->week->review())->toMatchArray(['unplanned_cents' => 65000])
        ->and($this->week->review()['pareto'][0])->toMatchArray(['name' => 'Casa', 'cents' => 65000, 'percent' => 100]);
});

it('keeps the Pareto of a closed week without names or notes (D-07)', function () {
    $this->week->spend('Comida fuera', 60000, '2026-12-14', planned: false, note: 'salí tarde');
    $this->week->depositOn('2026-12-17');
    $this->week->close('2026-12-10')->assertCreated();

    $kept = json_encode(Cycle::query()->closed()->sole()->snapshot, JSON_UNESCAPED_UNICODE);
    expect($kept)->not->toContain('Comida')->not->toContain('tarde')
        ->and($this->week->history()[0]['pareto'][0])->toMatchArray(['name' => 'Comida fuera', 'cents' => 60000, 'percent' => 100]);
});
