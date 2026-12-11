<?php

use App\Models\PaySchedule;
use App\Models\Transaction;
use App\Services\Cycles\PayCycleService;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;
use Tests\Support\Scenario;

it('keeps the ending cycle on payday until the deposit is registered (TC-015, RN-09, RN-20)', function () {
    $s = Scenario::create();
    $cycles = app(PayCycleService::class);
    $cycles->recordPayDeposit($s->personal, 785000, '2026-12-10');

    $before = $cycles->window($s->personal, CarbonImmutable::parse('2026-12-17'));

    expect($before->startedOn)->toBe('2026-12-10')
        ->and($before->nextPayday)->toBe('2026-12-17')
        ->and($before->isPaydayToday)->toBeTrue()
        ->and($before->name())->toBe('Semana 51');

    $cycles->recordPayDeposit($s->personal, 785000, '2026-12-17');
    $after = $cycles->window($s->personal, CarbonImmutable::parse('2026-12-17'));

    expect($after->startedOn)->toBe('2026-12-17')
        ->and($after->nextPayday)->toBe('2026-12-24')
        ->and($after->isPaydayToday)->toBeFalse()
        ->and($after->name())->toBe('Semana 52');
});

it('uses a payday moved by exception (TC-016)', function () {
    $s = Scenario::create();
    PaySchedule::query()->where('ledger_id', $s->personal->id)->update(['exceptions' => json_encode(['2026-12-24' => '2026-12-23'])]);
    app(PayCycleService::class)->recordPayDeposit($s->personal, 785000, '2026-12-17');
    $s->scheduled(30000, '2026-12-23');
    $s->scheduled(40000, '2026-12-24');

    $free = $s->free('2026-12-18');

    expect($free->cycle->nextPayday)->toBe('2026-12-23')
        ->and($free->duePaymentsCents)->toBe(30000);
});

it('flags a late pay and keeps the cycle open until the deposit arrives', function () {
    $s = Scenario::create();
    $cycles = app(PayCycleService::class);
    $cycles->recordPayDeposit($s->personal, 785000, '2026-12-10');

    $window = $cycles->window($s->personal, CarbonImmutable::parse('2026-12-18'));

    expect($window->startedOn)->toBe('2026-12-10')
        ->and($window->isPayOverdue)->toBeTrue();
});

it('forgets a cycle whose deposit was voided (RN-18)', function () {
    $s = Scenario::create();
    $cycles = app(PayCycleService::class);
    $cycles->recordPayDeposit($s->personal, 785000, '2026-12-10');
    $cycles->recordPayDeposit($s->personal, 785000, '2026-12-17');

    app(TransactionService::class)->void(Transaction::query()->latest('id')->firstOrFail(), 'Depósito registrado por error');

    expect($cycles->window($s->personal, CarbonImmutable::parse('2026-12-18'))->startedOn)->toBe('2026-12-10');
});

it('replays a pay deposit without starting a second cycle', function () {
    $s = Scenario::create();
    $cycles = app(PayCycleService::class);

    $first = $cycles->recordPayDeposit($s->personal, 785000, '2026-12-17', clientUuid: '6f2b8f40-1c1e-4c6e-9b5e-0d1f2a3b4c5d');
    $again = $cycles->recordPayDeposit($s->personal, 785000, '2026-12-17', clientUuid: '6f2b8f40-1c1e-4c6e-9b5e-0d1f2a3b4c5d');

    expect($again->id)->toBe($first->id)->and(naturalCents($s->checking))->toBe(785000);
});
