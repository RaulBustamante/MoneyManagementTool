<?php

use App\Enums\SystemCategory;
use App\Services\Debts\DebtEditor;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-16 18:00:00');
    $s = $this->s = Scenario::create();
    $s->confirmTwoFactor();
    $this->api = fn () => signInWithSecondFactor($s->user);
    $this->business = "/api/ledgers/{$s->business->id}";
});

it('adds clients with their subscription and keeps the monthly recurring revenue (NEG-04)', function () {
    $s = $this->s;
    $till = $s->account('Caja', ledger: $s->business);
    $s->opening($till, 100000, '2026-09-01');
    $s->record($s->composeBusiness()->businessSale($till, $s->systemCategory(SystemCategory::Sales, $s->business), 100000, 16000, '2026-12-03'));
    $add = fn (string $name, ?int $monthly, string $from) => ($this->api)()->postJson("{$this->business}/clients", ['name' => $name, 'monthly_cents' => $monthly, 'started_on' => $from])->assertCreated()->json('data.id');
    $add('Inmobiliaria Norte', 500000, '2026-10-01');
    $add('Agente Centro', 300000, '2026-12-02');
    $gone = $add('Agencia Costa', 200000, '2026-09-01');
    $add('Proyecto único', null, '2026-11-15');
    ($this->api)()->patchJson("{$this->business}/clients/{$gone}", ['ended_on' => '2026-12-10'])->assertOk();

    $board = ($this->api)()->getJson("{$this->business}/clients")->assertOk()->json('data');

    expect($board)->toMatchArray(['mrr_cents' => 800000, 'active' => 3, 'new_cents' => 300000, 'lost_cents' => 200000, 'billed_cents' => 100000])
        ->and(array_column($board['history'], 'mrr_cents', 'month'))->toMatchArray(['2026-09' => 200000, '2026-10' => 700000, '2026-11' => 700000, '2026-12' => 800000])
        ->and(collect($board['clients'])->firstWhere('id', $gone))->toMatchArray(['name' => 'Agencia Costa', 'active' => false, 'ended_on' => '2026-12-10']);
});

it('keeps clients in the business ledger (NEG-04, NFR-05)', function () {
    ($this->api)()->getJson("/api/ledgers/{$this->s->personal->id}/clients")->assertNotFound();
    ($this->api)()->postJson("/api/ledgers/{$this->s->personal->id}/clients", ['name' => 'X', 'started_on' => '2026-12-01'])->assertForbidden();
    $id = ($this->api)()->postJson("{$this->business}/clients", ['name' => 'Cliente', 'started_on' => '2026-12-01'])->json('data.id');
    ($this->api)()->patchJson("{$this->business}/clients/{$id}", ['ended_on' => '2026-11-01'])
        ->assertUnprocessable()->assertJsonFragment(['message' => 'Un cliente no puede irse antes de haber empezado.']);
});

it('shows one-off investments apart and how much of them the business has paid back (NEG-05)', function () {
    $s = $this->s;
    $till = $s->account('Caja', ledger: $s->business);
    $sales = $s->systemCategory(SystemCategory::Sales, $s->business);
    $equipment = $s->category('Equipo', ledger: $s->business);
    ($this->api)()->patchJson("{$this->business}/categories/{$equipment->id}", ['one_off' => true])->assertOk();
    $s->opening($till, 2000000, '2026-09-15');
    $s->record($s->composeBusiness()->businessExpense($till, $equipment->refresh(), 1000000, 160000, '2026-10-05'));
    $s->record($s->composeBusiness()->businessSale($till, $sales, 300000, 48000, '2026-10-10'));
    $s->record($s->composeBusiness()->businessSale($till, $sales, 250000, 40000, '2026-11-10'));
    $s->record($s->composeBusiness()->businessSale($till, $sales, 100000, 16000, '2026-12-03'));

    $october = ($this->api)()->getJson("{$this->business}/statements?month=2026-10")->assertOk()->json('data');

    expect($october['income_statement'])->toMatchArray([
        'expenses' => [['id' => $equipment->id, 'name' => 'Equipo', 'cents' => 1000000, 'one_off' => true]],
        'income_cents' => 300000, 'one_off_cents' => 1000000, 'operating_cents' => 300000, 'result_cents' => -700000,
    ])
        // 650,000 of running result since October; at 275,000 a month, two more months.
        ->and($october['recovery'])->toBe(['since' => '2026-10', 'invested_cents' => 1000000, 'recovered_cents' => 650000, 'percent' => 65, 'months_left' => 2]);
});

it('lists the debts already paid off with what they cost over what was borrowed (COM-09)', function () {
    $s = $this->s;
    $s->opening($s->checking, 2000000, '2026-11-01');
    $loan = $s->loan();
    $loanAccount = $s->debtAccount($loan);
    $s->opening($loanAccount, 1000000, '2026-11-01');
    $s->record($s->composeDebt()->loanPayment($s->checking, $loanAccount, 1000000, 50000, 8000, 0, '2026-12-10'));
    $card = $s->card();
    $cardAccount = $s->debtAccount($card);
    $s->opening($cardAccount, 50000, '2026-11-01');
    $s->record($s->composeDebt()->cardCharges($cardAccount, 5000, 800, 0, '2026-12-05'));
    $s->record($s->composeDebt()->cardPayment($s->checking, $cardAccount, 55800, '2026-12-10'));
    app(DebtEditor::class)->update($loan, ['archived' => true]);
    app(DebtEditor::class)->update($card, ['archived' => true]);

    $paid = collect(($this->api)()->getJson("/api/ledgers/{$s->personal->id}/paid-off-debts")->assertOk()->json('data'))->keyBy('id');

    expect($paid)->toHaveCount(2)
        ->and($paid[$loan->id])->toMatchArray(['type' => 'loan', 'from' => '2026-11-01', 'paid_off_on' => '2026-12-16', 'original_cents' => 1000000, 'paid_cents' => 1058000, 'cost_cents' => 58000, 'cost_percent' => 6])
        ->and($paid[$card->id])->toMatchArray(['type' => 'credit_card', 'original_cents' => 50000, 'paid_cents' => 55800, 'cost_cents' => 5800, 'cost_percent' => 12]);
});
