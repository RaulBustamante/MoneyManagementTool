<?php

use App\Enums\BenefitType;
use App\Enums\EnvelopeType;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->s->confirmTwoFactor();
    $this->s->opening($this->s->checking, 200000);
    $this->url = "/api/ledgers/{$this->s->personal->id}";
    $this->api = signInWithSecondFactor($this->s->user);
    $this->overview = fn (): array => $this->api->getJson("{$this->url}/overview")->assertOk()->json('data');
});

it('shows the ending cycle on payday and starts the new one with the deposit (TC-002, TC-015)', function () {
    $loan = $this->api->postJson("{$this->url}/debts", [
        'type' => 'payroll', 'name' => 'Crédito por nómina', 'balance_cents' => 780000, 'ordinary_rate' => 24, 'payroll_deducted' => true,
        'installment_cents' => 52000, 'next_due_on' => '2026-12-17', 'recurrence' => 'weekly',
    ])->assertCreated()->json('data.id');
    $this->travelTo('2026-12-17 18:00:00');

    $before = ($this->overview)();
    expect($before['cycle'])->toMatchArray(['next_payday' => '2026-12-17', 'is_payday_today' => true])
        ->and($before['free']['free_cents'])->toBe(200000) // the payroll installment never counts against it
        ->and($before['pay']['deductions'])->toHaveCount(1);
    // 7,800 × 24 % ÷ 360 × 7 = 36.40 plus VAT 5.82
    $deduction = $before['pay']['deductions'][0];
    expect($deduction)->toMatchArray(['debt_id' => $loan, 'capital_cents' => 47778, 'interest_cents' => 4222]);

    $this->api->postJson("{$this->url}/pay-deposits", [
        'net_cents' => 785000, 'client_uuid' => (string) Str::uuid(),
        'deductions' => [['scheduled_payment_id' => $deduction['scheduled_payment_id'], 'capital_cents' => 42000, 'interest_cents' => 10000]],
    ])->assertCreated();

    $after = ($this->overview)();
    expect($after['cycle'])->toMatchArray(['started_on' => '2026-12-17', 'next_payday' => '2026-12-24', 'is_payday_today' => false])
        ->and($after['free']['free_cents'])->toBe(985000)
        ->and($after['debts'][0]['balance_cents'])->toBe(738000)
        ->and(collect($after['categories'])->firstWhere('system_key', 'salary')['spent_cents'])->toBe(-837000)
        ->and($this->api->getJson("{$this->url}/transactions")->json('data.0'))->toMatchArray(['title' => 'Cobro de nómina', 'amount_cents' => 785000, 'direction' => 'in']);
});

it('moves a payday for a holiday and back (TC-016, MOT-05)', function () {
    $this->api->postJson("{$this->url}/pay-schedule/move", ['from' => '2026-12-17', 'to' => '2026-12-16'])->assertOk();
    expect(($this->overview)()['cycle']['next_payday'])->toBe('2026-12-16');

    $this->api->postJson("{$this->url}/pay-schedule/move", ['from' => '2026-12-16', 'to' => '2026-12-17'])->assertOk();
    expect(($this->overview)()['cycle']['next_payday'])->toBe('2026-12-17');

    $this->api->postJson("{$this->url}/pay-schedule/move", ['from' => '2026-12-17', 'to' => '2026-12-30'])
        ->assertUnprocessable()->assertJsonPath('message', 'El cobro se puede mover hasta seis días de su fecha normal.');
});

it('counts a benefit only when it arrives, and expects it again if the deposit is voided (TC-006, RN-03)', function () {
    $benefit = $this->api->postJson("{$this->url}/benefits", ['type' => BenefitType::Aguinaldo->value, 'expected_cents' => 1200000, 'expected_on' => '2026-12-18'])->assertCreated()->json('data.id');
    expect(($this->overview)()['free']['free_cents'])->toBe(200000)->and(($this->overview)()['benefits'])->toHaveCount(1);

    $receive = ['account_id' => $this->s->checking->id, 'amount_cents' => 1150000, 'client_uuid' => (string) Str::uuid()];
    $income = $this->api->postJson("{$this->url}/benefits/{$benefit}/receive", $receive)->assertCreated()->json('data.id');
    $this->api->postJson("{$this->url}/benefits/{$benefit}/receive", $receive)->assertCreated();
    $this->api->postJson("{$this->url}/benefits/{$benefit}/receive", [...$receive, 'client_uuid' => (string) Str::uuid()])
        ->assertUnprocessable()->assertJsonPath('message', 'Esa prestación ya está registrada como recibida.');
    expect(($this->overview)()['free']['free_cents'])->toBe(1350000)->and(($this->overview)()['benefits'])->toBe([]);

    $this->api->postJson("{$this->url}/transactions/{$income}/void", [])->assertOk();
    expect(($this->overview)()['free']['free_cents'])->toBe(200000)->and(($this->overview)()['benefits'])->toHaveCount(1);
});

it('sets aside at most what is free and says how much (TC-012, RN-12)', function () {
    $this->s->scheduled(120000, '2026-12-16');
    $envelope = $this->s->envelope('Abono extra', EnvelopeType::DebtExtra);

    $this->api->postJson("{$this->url}/envelopes/{$envelope->id}/reserve", ['amount_cents' => 400000])->assertOk()->assertJsonPath('data.moved_cents', 80000);
    expect(($this->overview)()['free']['free_cents'])->toBe(0);

    $this->api->postJson("{$this->url}/envelopes/{$envelope->id}/release", ['amount_cents' => 30000])->assertOk()->assertJsonPath('data.moved_cents', 30000);
    expect(($this->overview)()['free']['free_cents'])->toBe(30000);
});

it('gives the money back when an envelope is closed', function () {
    $id = $this->api->postJson("{$this->url}/envelopes", ['name' => 'Viaje', 'target_cents' => 500000])->assertCreated()->json('data.id');
    $this->api->postJson("{$this->url}/envelopes/{$id}/reserve", ['amount_cents' => 50000])->assertOk();
    $this->api->patchJson("{$this->url}/envelopes/{$id}", ['archived' => true])->assertOk();

    expect(($this->overview)()['free']['free_cents'])->toBe(200000)
        ->and(collect(($this->overview)()['envelopes'])->firstWhere('id', $id))->toBeNull();
});

it('reserves the essential budget and lets go of it when the category stops being essential (TC-005)', function () {
    $super = $this->api->postJson("{$this->url}/categories", ['name' => 'Despensa', 'essential' => true, 'weekly_budget_cents' => 90000])->assertCreated()->json('data.id');
    $free = fn (): int => ($this->overview)()['free']['free_cents'];
    expect($free())->toBe(110000);

    $buy = fn (int $cents) => $this->api->postJson("{$this->url}/expenses", ['account_id' => $this->s->checking->id, 'category_id' => $super, 'amount_cents' => $cents, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    $buy(64000);
    expect($free())->toBe(110000);
    $buy(40000);
    expect($free())->toBe(96000);

    $this->api->patchJson("{$this->url}/categories/{$super}", ['weekly_budget_cents' => 150000])->assertOk();
    expect($free())->toBe(50000);
    $this->api->patchJson("{$this->url}/categories/{$super}", ['essential' => false])->assertOk();
    expect($free())->toBe(96000);
});

it('protects the categories of the engine', function () {
    $this->api->patchJson("{$this->url}/categories/{$this->s->salary->id}", ['name' => 'Otra'])->assertUnprocessable();
});
