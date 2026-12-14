<?php

use App\Enums\AccountType;
use Illuminate\Support\Str;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->week = new WeekFlow($this->s);
    $this->reserve = $this->s->account('Colchón', AccountType::Savings, forLiving: false);
    $this->indicators = fn (): array => $this->week->overview('indicators');
});

it('says nothing while there is nothing to work it out with', function () {
    expect(($this->indicators)())->toMatchArray([
        'backup_days' => null, 'reserve_cents' => 0, 'interest_cents' => 0, 'unplanned_percent' => null, 'savings_percent' => null,
    ]);
});

it('counts how many days the reserve lasts (TC-029, RN-16)', function () {
    $this->s->opening($this->s->checking, 3000000);
    $this->s->opening($this->reserve, 950000);
    foreach (['2026-12-18', '2026-12-25', '2027-01-01', '2027-01-08'] as $day) {
        $this->week->spend('Súper', 210000, $day);
    }
    $this->week->spend('Comida fuera', 99000, '2027-01-08'); // not essential
    $this->s->scheduled(300000, '2027-01-20', ['essential' => true, 'recurrence' => 'monthly', 'series_uuid' => (string) Str::uuid()]);
    $this->travelTo('2027-01-14 18:00:00');

    expect(($this->indicators)())->toMatchArray([
        'backup_days' => 23, 'reserve_cents' => 950000, 'essential_daily_cents' => 39863, 'essential_is_estimate' => false,
    ]);

    // A bill that repeats weighs by its daily share; paying it does not count it twice (RN-01).
    $water = $this->s->scheduled(300000, '2027-01-13', ['essential' => true, 'recurrence' => 'yearly', 'series_uuid' => (string) Str::uuid()]);
    $this->s->record($this->s->compose()->expense($this->s->checking, $this->s->named('Servicios'), 300000, '2027-01-13', payment: $water));
    expect(($this->indicators)()['essential_daily_cents'])->toBe(39863);
});

it('starts from the essential week of the Foto de hoy', function () {
    $this->s->opening($this->reserve, 900000);
    $this->s->essentialBudget($this->s->named('Súper'), 210000);

    expect(($this->indicators)())->toMatchArray(['backup_days' => 30, 'essential_daily_cents' => 30000, 'essential_is_estimate' => true]);
});

it('adds up the interest of the last 30 days', function () {
    $this->s->opening($this->s->checking, 1000000);
    $loan = $this->s->debtAccount($this->s->loan());
    $this->s->opening($loan, 500000);
    $this->s->record($this->s->composeDebt()->loanPayment($this->s->checking, $loan, 40000, 1000, 160, 0, '2026-12-14'));
    $this->s->record($this->s->composeDebt()->loanPayment($this->s->checking, $loan, 40000, 9000, 1440, 0, '2026-11-14'));

    expect(($this->indicators)()['interest_cents'])->toBe(1160);
});

it('measures how much of what came in built something', function () {
    $this->s->opening($this->s->checking, 100000);
    $this->week->depositOn('2026-12-17');
    $this->s->record($this->s->compose()->transfer($this->s->checking, $this->reserve, 78500, '2026-12-17'));
    expect(($this->indicators)()['savings_percent'])->toBe(10);

    // Beyond its installment, a loan payment also builds.
    $debt = $this->s->loan();
    $loan = $this->s->debtAccount($debt);
    $this->s->opening($loan, 500000);
    $due = $this->s->scheduled(30000, '2026-12-17', ['debt_id' => $debt->id]);
    $this->s->record($this->s->composeDebt()->loanPayment($this->s->checking, $loan, 30000, 0, 0, 0, '2026-12-17', $due));
    expect(($this->indicators)()['savings_percent'])->toBe(10);
    $this->s->record($this->s->composeDebt()->loanPayment($this->s->checking, $loan, 78500, 0, 0, 0, '2026-12-17'));
    expect(($this->indicators)()['savings_percent'])->toBe(20);
});

it('takes the unplanned share from the last closed week', function () {
    $this->s->opening($this->s->checking, 1000000);
    $this->week->spend('Súper', 62000, '2026-12-14');
    $this->week->spend('Café', 38000, '2026-12-14', planned: false);
    $this->week->depositOn('2026-12-17');
    expect(($this->indicators)()['unplanned_percent'])->toBeNull();

    $this->week->post("accounts/{$this->reserve->id}/reconcile", ['balance_cents' => 0])->assertOk();
    $this->week->close('2026-12-10')->assertCreated();
    expect(($this->indicators)()['unplanned_percent'])->toBe(38);
});
