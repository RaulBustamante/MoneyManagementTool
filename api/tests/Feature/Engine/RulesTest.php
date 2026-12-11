<?php

use App\Enums\EnvelopeType;
use App\Services\Rules\EnvelopeService;
use App\Services\Rules\PlannedClassifier;
use Tests\Support\Scenario;

it('marks expenses planned or improvised by default (TC-011, RN-13)', function () {
    $s = Scenario::create();
    $classifier = app(PlannedClassifier::class);
    $groceries = $s->category('Súper', essential: true);
    $food = $s->category('Comida fuera', weeklyCapCents: 50000);
    $coffee = $s->category('Café');

    expect($classifier->isPlanned($groceries, 64000, null))->toBeTrue()
        ->and($classifier->isPlanned($food, 38000, 50000))->toBeTrue()
        ->and($classifier->isPlanned($food, 60000, 50000))->toBeFalse()
        ->and($classifier->isPlanned($coffee, 5500, null))->toBeFalse();
});

it('does not let anyone feed a card envelope by hand (RN-05)', function () {
    $s = Scenario::create();
    $card = $s->card();
    $envelope = $card->envelope()->firstOrFail();

    expect($envelope->type)->toBe(EnvelopeType::CardPayment)
        ->and(fn () => app(EnvelopeService::class)->reserveFromFree($envelope, 1000, 5000, '2026-12-14'))
        ->toThrow(DomainException::class);
});
