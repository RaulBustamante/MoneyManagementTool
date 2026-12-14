<?php

use App\Enums\DebtType;
use App\Models\Cycle;
use App\Services\Cards\StatementData;
use App\Services\Ledgers\DebtService;
use Illuminate\Support\Facades\DB;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->week = new WeekFlow($this->s);
    $this->s->opening($this->s->checking, 2000000);
    $this->loanAt = function (string $cat): void {
        $debt = app(DebtService::class)->open($this->s->personal, DebtType::Fintech, "Préstamo al {$cat}", ['cat' => $cat]);
        $this->s->record($this->s->composeDebt()->loanDisbursement($this->s->checking, $this->s->debtAccount($debt), 300000, '2026-12-14'));
    };
});

it('finds nothing to answer for in a quiet week (TC-060)', function () {
    $this->week->depositOn('2026-12-17');

    expect($this->week->review()['questions'])->toEqual([
        'paid' => ['ok' => true, 'due' => 0, 'items' => []],
        'caps' => ['ok' => null, 'items' => []], // there was no cap to respect
        'debt' => ['ok' => true, 'items' => []],
    ]);
});

it('answers with what was due, the caps and the new expensive debt of the week (TC-060, CIE-01)', function () {
    $dinner = $this->s->named('Comida fuera');
    $dinner->update(['weekly_cap_cents' => 50000]);
    $this->s->category('Cine', weeklyCapCents: 20000);
    $this->week->spend('Comida fuera', 62000, '2026-12-14');
    $this->week->spend('Cine', 20000, '2026-12-14');

    $card = $this->s->card('Tarjeta Oro');
    $card->update(['cat' => 68]);
    $this->s->statement($card, new StatementData('2026-12-03', '2026-12-15', 625000, 625000, plannedPaymentCents: 125000));
    $this->s->record($this->s->composeDebt()->cardPayment($this->s->checking, $this->s->debtAccount($card), 125000, '2026-12-14'));
    $late = $this->s->scheduled(30000, '2026-12-08', ['name' => 'Agua']);
    $internet = $this->s->scheduled(65000, '2026-12-17', ['name' => 'Internet']); // due on payday, still of this week
    $this->s->scheduled(10000, '2026-12-18');
    $this->s->scheduled(52000, '2026-12-16', ['payroll_deducted' => true]);
    $this->week->depositOn('2026-12-17');
    $dinner->update(['weekly_cap_cents' => 90000]); // the cap of the next week

    expect($this->week->review()['questions'])->toEqual([
        'paid' => ['ok' => false, 'due' => 3, 'items' => [
            ['id' => $late->id, 'cents' => 30000, 'currency' => 'MXN', 'name' => 'Agua'],
            ['id' => $internet->id, 'cents' => 65000, 'currency' => 'MXN', 'name' => 'Internet'],
        ]],
        'caps' => ['ok' => false, 'items' => [['id' => $dinner->id, 'cents' => 12000, 'currency' => 'MXN', 'name' => 'Comida fuera']]],
        'debt' => ['ok' => false, 'items' => [['id' => $card->id, 'cents' => 500000, 'currency' => 'MXN', 'name' => 'Tarjeta Oro']]],
    ]);
});

it('only takes as expensive what costs more than the threshold (RN-17)', function () {
    ($this->loanAt)('30.0');
    ($this->loanAt)('30.1');
    $this->week->depositOn('2026-12-17');

    $debt = $this->week->review()['questions']['debt'];
    expect($debt['ok'])->toBeFalse()
        ->and(array_column($debt['items'], 'name'))->toBe(['Préstamo al 30.1'])
        ->and(array_column($debt['items'], 'cents'))->toBe([300000]);
});

it('does not call new what a card was already carrying', function () {
    $card = $this->s->card();
    $this->s->statement($card, new StatementData('2026-11-03', '2026-11-23', 500000, 500000));
    $this->s->statement($card, new StatementData('2026-12-03', '2026-12-15', 480000, 480000));
    $this->week->depositOn('2026-12-17');

    expect($this->week->review()['questions']['debt']['ok'])->toBeTrue();
});

it('keeps the adjustment of the week and asks about it in the next close (TC-061, CIE-06)', function () {
    $this->week->depositOn('2026-12-17');
    expect($this->week->review()['previous_adjustment'])->toBeNull();
    $this->week->close('2026-12-10', ['adjustment' => 'Llevar comida dos días'])->assertCreated();

    expect($this->week->overview('adjustment'))->toEqual(['iso_week' => 51, 'text' => 'Llevar comida dos días'])
        ->and((string) DB::table('cycles')->whereNotNull('closed_at')->value('adjustment'))->not->toContain('comida')
        ->and(fn () => Cycle::query()->closed()->sole()->update(['adjustment' => 'Otra cosa']))->toThrow(LogicException::class);

    $this->week->depositOn('2026-12-24');
    expect($this->week->review()['previous_adjustment'])->toEqual(['iso_week' => 51, 'text' => 'Llevar comida dos días']);
    $this->week->close('2026-12-17', ['previous_met' => true])->assertCreated();

    expect($this->week->overview('adjustment'))->toBeNull();
    expect(array_column($this->week->history(), 'adjustment_met'))->toBe([null, true])
        ->and(array_column($this->week->history(), 'adjustment'))->toBe([null, 'Llevar comida dos días']);
});

it('keeps the answers of a closed week as they were, with today\'s names', function () {
    $internet = $this->s->scheduled(65000, '2026-12-16', ['name' => 'Internet']);
    $this->week->depositOn('2026-12-17');
    $this->week->close('2026-12-10')->assertCreated();
    expect(json_encode(Cycle::query()->closed()->sole()->snapshot))->not->toContain('Internet');

    $this->s->record($this->s->compose()->expense($this->s->checking, $this->s->named('Servicios'), 65000, '2026-12-17', payment: $internet));
    $internet->update(['name' => 'Internet de la casa']);
    expect($this->week->history()[0]['questions']['paid'])->toMatchArray(['ok' => false, 'due' => 1])
        ->and($this->week->history()[0]['questions']['paid']['items'][0]['name'])->toBe('Internet de la casa');
});
