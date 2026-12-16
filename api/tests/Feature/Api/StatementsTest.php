<?php

use App\Enums\AccountType;
use App\Enums\SystemCategory;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-16 18:00:00');
    $s = $this->s = Scenario::create();
    $s->confirmTwoFactor();
    $savings = $s->account('Colchón', AccountType::Savings, forLiving: false);
    $card = $s->debtAccount($s->card());
    $till = $s->account('Caja', ledger: $s->business);

    $s->opening($s->checking, 400000, '2026-11-05');
    $s->opening($savings, 950000, '2026-11-05');
    $s->opening($till, 300000, '2026-11-05');
    // November: the pay, groceries and a dinner with the card.
    $s->record($s->compose()->expense($s->checking, $s->named('Súper'), 120000, '2026-11-10', true));
    $s->record($s->compose()->expense($card, $s->named('Comida fuera'), 50000, '2026-11-20', false));
    $s->record($s->compose()->income($s->checking, $s->salary, 785000, '2026-11-20'));
    // December: the pay, groceries, a coffee, the card paid and a sale of the business.
    $s->record($s->compose()->income($s->checking, $s->salary, 785000, '2026-12-04'));
    $s->record($s->compose()->expense($s->checking, $s->named('Súper'), 90000, '2026-12-05', true));
    $s->record($s->compose()->expense($s->checking, $s->named('Café'), 5500, '2026-12-06', false));
    $s->record($s->composeDebt()->cardPayment($s->checking, $card, 50000, '2026-12-10'));
    $s->record($s->composeBusiness()->businessSale($till, $s->systemCategory(SystemCategory::Sales, $s->business), 100000, 16000, '2026-12-03'));

    $this->statements = fn (string $query = '', ?int $ledger = null) => signInWithSecondFactor($s->user)
        ->getJson('/api/ledgers/'.($ledger ?? $s->personal->id).'/statements'.$query);
});

it('shows what the month is worth, with the business counted once (EST-01, LIB-05)', function () {
    $balance = ($this->statements)()->assertOk()->json('data.balance');

    expect($balance)->toBe([
        'assets' => [['group' => 'cash', 'cents' => 1704500], ['group' => 'savings', 'cents' => 950000]],
        'liabilities' => [],
        'assets_cents' => 2654500,
        'liabilities_cents' => 0,
        'net_worth_cents' => 2654500,
        'on' => '2026-12-16',
        'business_cents' => 400000, // 416,000 in the till minus 16,000 of VAT to pay
        'total_cents' => 3054500,
    ]);
});

it('says what came in, what went out and how the money at hand moved (EST-02)', function () {
    $data = ($this->statements)()->json('data');

    expect($data['income_statement'])->toMatchArray([
        'income' => [['id' => $this->s->salary->id, 'name' => 'Sueldo', 'cents' => 785000, 'one_off' => false]],
        'expenses' => [
            ['id' => $this->s->named('Súper')->id, 'name' => 'Súper', 'cents' => 90000, 'one_off' => false],
            ['id' => $this->s->named('Café')->id, 'name' => 'Café', 'cents' => 5500, 'one_off' => false],
        ],
        'income_cents' => 785000, 'expenses_cents' => 95500, 'result_cents' => 689500, 'spent_cents' => 95500, 'unplanned_cents' => 5500,
    ])
        ->and($data['cash_flow'])->toBe([
            'opening_cents' => 2015000, // 1,065,000 in the bank and 950,000 apart at the end of November
            'lines' => [['type' => 'debt_payment', 'cents' => -50000], ['type' => 'expense', 'cents' => -95500], ['type' => 'income', 'cents' => 785000]],
            'closing_cents' => 2654500,
        ])
        ->and($data)->toMatchArray(['month' => '2026-12', 'from' => '2026-12-01', 'to' => '2026-12-16', 'is_current' => true, 'first_month' => '2026-11']);
});

it('compares the month with the one before and keeps the history (EST-03, NIV-04)', function () {
    $data = ($this->statements)()->json('data');
    $november = [
        'month' => '2026-11', 'income_cents' => 785000, 'expenses_cents' => 170000, 'result_cents' => 615000, 'spent_cents' => 170000, 'unplanned_cents' => 50000,
        'one_off_cents' => 0, 'operating_cents' => 615000,
        'unplanned_percent' => 29, 'savings_percent' => 0, 'interest_cents' => 0, 'debt_cents' => 50000, 'net_worth_cents' => 1965000,
    ];

    expect($data['previous'])->toBe($november)
        ->and($data['history'])->toHaveCount(2)
        ->and($data['history'][0])->toBe($november)
        ->and($data['history'][1])->toMatchArray(['month' => '2026-12', 'unplanned_percent' => 6, 'debt_cents' => 0, 'net_worth_cents' => 2654500]);
});

it('shows a closed month as it ended', function () {
    $data = ($this->statements)('?month=2026-11')->assertOk()->json('data');

    expect($data)->toMatchArray(['month' => '2026-11', 'to' => '2026-11-30', 'is_current' => false, 'previous' => null])
        ->and($data['balance'])->toMatchArray([
            'assets' => [['group' => 'cash', 'cents' => 1065000], ['group' => 'savings', 'cents' => 950000]],
            'liabilities' => [['group' => 'cards', 'cents' => 50000]],
            'net_worth_cents' => 1965000,
        ]);
});

it('gives the business its own statements, without VAT (NEG-05)', function () {
    $data = ($this->statements)('', $this->s->business->id)->assertOk()->json('data');

    expect($data['income_statement'])->toMatchArray(['income_cents' => 100000, 'expenses_cents' => 0, 'result_cents' => 100000])
        ->and($data['balance'])->toMatchArray([
            'liabilities' => [['group' => 'payable', 'cents' => 16000]], 'net_worth_cents' => 400000, 'business_cents' => null, 'total_cents' => 400000,
        ])
        ->and($data['history'][1]['savings_percent'])->toBeNull();
});

it('refuses a month that has not started or is not a month', function () {
    ($this->statements)('?month=2027-01')->assertUnprocessable()->assertJsonPath('message', 'Ese mes todavía no empieza.');
    ($this->statements)('?month=diciembre')->assertUnprocessable()->assertJsonValidationErrors('month');
});
