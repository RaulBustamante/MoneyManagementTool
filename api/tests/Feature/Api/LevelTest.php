<?php

use App\Enums\AccountType;
use App\Enums\DebtType;
use App\Models\Cycle;
use App\Models\Debt;
use App\Services\Cards\StatementData;
use App\Services\Ledgers\DebtService;
use Carbon\CarbonImmutable;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->week = new WeekFlow($this->s);
    $this->reserve = $this->s->account('Colchón', AccountType::Savings, forLiving: false);
    $this->s->essentialBudget($this->s->named('Súper'), 210000); // 300 a day: one month is 9,000
    $this->level = fn (): array => $this->week->overview('level');
    $this->startAt = fn (int $level) => $this->s->personal->forceFill(['setup_completed_at' => now(), 'level' => $level])->save();
    $this->loan = function (?string $cat, int $cents, DebtType $type = DebtType::Fintech): Debt {
        $debt = app(DebtService::class)->open($this->s->personal, $type, "Préstamo {$cat}", ['cat' => $cat]);
        $this->s->opening($this->s->debtAccount($debt), $cents);

        return $debt;
    };
    $this->closed = function (string $from, int $leftover): void {
        $start = CarbonImmutable::parse($from);
        Cycle::create([
            'ledger_id' => $this->s->personal->id, 'started_on' => $from, 'iso_year' => 2026, 'iso_week' => $start->isoWeek(), 'closed_at' => now(),
            'snapshot' => ['from' => $from, 'to' => $start->addDays(6)->toDateString(), 'leftover_cents' => $leftover, 'spent_cents' => 0, 'unplanned_cents' => 0, 'debt_paid_cents' => 0, 'last_transaction_id' => 0],
        ]);
    };
});

it('leaves the first level with the photo and four closes in a row (NIV-01)', function () {
    foreach (['2026-11-12', '2026-11-19', '2026-11-26'] as $from) {
        ($this->closed)($from, 5000);
    }
    expect(($this->level)())->toMatchArray(['current' => 1, 'closes' => 3, 'closes_goal' => 4, 'recover' => null]);

    ($this->closed)('2026-12-03', 0);
    expect(($this->level)())->toMatchArray(['current' => 1, 'closes' => 4]); // the Foto de hoy is still missing
    $this->s->personal->forceFill(['setup_completed_at' => now()])->save();
    expect(($this->level)())->toMatchArray(['current' => 2, 'reached_on' => '2026-12-14', 'reserve_goal_cents' => 900000]);
});

it('starts counting closes again after a week below zero or a week without its close', function () {
    foreach (['2026-11-05', '2026-11-12', '2026-11-26', '2026-12-03'] as $from) {
        ($this->closed)($from, 5000);
    }
    expect(($this->level)()['closes'])->toBe(2);

    ($this->closed)('2026-12-10', -100);
    expect(($this->level)()['closes'])->toBe(0);
});

it('moves to the next level by itself when the reserve reaches a month (TC-028)', function () {
    ($this->startAt)(2);
    ($this->loan)('95', 420000);
    $this->s->opening($this->reserve, 899900);
    expect(($this->level)())->toMatchArray(['current' => 2, 'reserve_goal_cents' => 900000]);

    $this->s->opening($this->s->checking, 100000);
    $this->s->record($this->s->compose()->transfer($this->s->checking, $this->reserve, 100, '2026-12-14'));
    expect(($this->level)())->toMatchArray(['current' => 3, 'reached_on' => '2026-12-14', 'recover' => null]);
});

it('only counts as expensive what charges interest above the threshold (TC-053, RN-17)', function () {
    ($this->startAt)(3);
    $this->s->opening($this->reserve, 900000);
    $card = $this->s->card();
    $card->update(['cat' => 68]);
    $account = $this->s->debtAccount($card);
    $this->s->record($this->s->compose()->installmentPurchase($account, $this->s->named('Casa'), 780000, 12, '2026-12-01'));
    $this->s->statement($card, new StatementData('2026-12-03', '2026-12-23', 65000, 65000));
    $this->s->record($this->s->compose()->expense($account, $this->s->named('Súper'), 50000, '2026-12-10'));
    ($this->loan)('30.0', 300000);
    $expensive = ($this->loan)('30.1', 200000);

    expect(($this->level)())->toMatchArray(['current' => 3])
        ->and(($this->level)()['expensive'])->toEqual(['cents' => 200000, 'items' => [['id' => $expensive->id, 'cents' => 200000]], 'unknown' => []]);

    $this->s->opening($this->s->checking, 300000);
    $this->s->record($this->s->composeDebt()->loanPayment($this->s->checking, $this->s->debtAccount($expensive), 200000, 0, 0, 0, '2026-12-14'));
    expect(($this->level)()['current'])->toBe(4); // whoever pays the card in full has no expensive debt
});

it('counts what a card statement was short of, also after the next cut', function () {
    ($this->startAt)(3);
    $card = $this->s->card();
    $card->update(['cat' => 68]);
    $account = $this->s->debtAccount($card);
    $this->s->opening($this->s->checking, 900000);
    $this->s->opening($account, 625000, '2026-12-01');
    $this->s->statement($card, new StatementData('2026-12-03', '2026-12-15', 625000, 625000));
    $this->s->record($this->s->composeDebt()->cardPayment($this->s->checking, $account, 125000, '2026-12-10'));
    expect(($this->level)()['expensive']['cents'])->toBe(0); // it is not due yet

    $this->travelTo('2026-12-16 18:00:00');
    expect(($this->level)()['expensive']['cents'])->toBe(500000);

    $this->travelTo('2027-01-04 18:00:00');
    $this->s->statement($card, new StatementData('2027-01-03', '2027-01-15', 500000, 500000));
    expect(($this->level)()['expensive']['cents'])->toBe(500000);
});

it('does not call a level done while a debt has no known cost', function () {
    ($this->startAt)(3);
    $this->s->opening($this->reserve, 900000);
    $unknown = ($this->loan)(null, 100000);
    ($this->loan)(null, 100000, DebtType::Family);

    expect(($this->level)())->toMatchArray(['current' => 3])
        ->and(($this->level)()['expensive'])->toEqual(['cents' => 0, 'items' => [], 'unknown' => [$unknown->id]]);
});

it('never goes down: what was lost becomes the priority (TC-054, RN-15)', function () {
    ($this->startAt)(2);
    ($this->loan)('95', 420000);
    $this->s->opening($this->reserve, 900000);
    expect(($this->level)())->toMatchArray(['current' => 3, 'recover' => null]);

    $this->s->record($this->s->compose()->transfer($this->reserve, $this->s->checking, 500000, '2026-12-14'));
    expect(($this->level)())->toMatchArray(['current' => 3, 'recover' => 2, 'reserve_goal_cents' => 900000]);

    $this->s->record($this->s->compose()->transfer($this->s->checking, $this->reserve, 500000, '2026-12-14'));
    expect(($this->level)()['recover'])->toBeNull();
});

it('has no level in the business ledger', function () {
    expect($this->week->overviewOf($this->s->business)['level'])->toBeNull();
});
