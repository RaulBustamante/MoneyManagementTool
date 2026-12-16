<?php

use App\Services\Examples\ExampleCalendar;
use Carbon\CarbonImmutable;

$day = fn (string $date): CarbonImmutable => CarbonImmutable::parse($date, 'America/Tijuana');

it('ends the closed weeks on the Thursday before today', function () use ($day) {
    $calendar = ExampleCalendar::endingOn($day('2026-12-16'));

    expect($calendar->start->toDateString())->toBe('2026-11-16')
        ->and($calendar->firstPayday->toDateString())->toBe('2026-11-19')
        ->and(count($calendar->days()))->toBe(31)
        ->and($calendar->week($day('2026-11-18')))->toBe(0)
        ->and($calendar->offset($day('2026-11-18')))->toBe(2)
        ->and($calendar->week($day('2026-11-19')))->toBe(1)
        ->and($calendar->week($day('2026-12-16')))->toBe(4)
        ->and($calendar->offset($day('2026-12-16')))->toBe(6);

    $paydays = array_values(array_filter($calendar->days(), fn (CarbonImmutable $date): bool => $calendar->isPayday($date)));
    expect(array_map(fn (CarbonImmutable $date): string => $date->toDateString(), $paydays))->toBe(['2026-11-19', '2026-11-26', '2026-12-03', '2026-12-10']);
});

it('leaves a Thursday that is today for the person', function () use ($day) {
    $calendar = ExampleCalendar::endingOn($day('2026-12-17'));

    expect($calendar->firstPayday->toDateString())->toBe('2026-11-19')
        ->and($calendar->isPayday($day('2026-12-17')))->toBeFalse()
        ->and($calendar->week($day('2026-12-17')))->toBe(5);
});
