<?php

use App\Enums\SystemAccount;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->s->confirmTwoFactor();
    $this->s->opening($this->s->checking, 200000);
    $this->cash = $this->s->account('Cuenta del negocio', ledger: $this->s->business);
    $this->url = "/api/ledgers/{$this->s->business->id}";
    $this->api = signInWithSecondFactor($this->s->user);
    $this->business = fn (): array => $this->api->getJson("{$this->url}/overview")->assertOk()->json('data.business');
    $this->sale = fn (array $data = []) => $this->api->postJson("{$this->url}/sales", [
        'account_id' => $this->cash->id, 'subtotal_cents' => 600000, 'vat_cents' => 96000, 'client_uuid' => (string) Str::uuid(), ...$data,
    ]);
});

it('collects VAT as a liability and sets the taxes aside (TC-051, NEG-01, NEG-02)', function () {
    ($this->sale)()->assertCreated();

    expect(($this->business)())->toMatchArray([
        'cash_cents' => 696000, 'vat_due_cents' => 96000, 'income_tax_cents' => 6000, 'tax_reserve_cents' => 102000,
        'available_cents' => 594000, 'month_collected_cents' => 600000, 'month_profit_cents' => 600000,
    ]);
    expect($this->api->getJson("{$this->url}/overview")->json('data.free'))->toBeNull() // LIB-03
        ->and($this->api->getJson("{$this->url}/transactions")->json('data.0'))->toMatchArray(['title' => 'Ventas', 'amount_cents' => 696000]);
});

it('credits what the customer withheld', function () {
    // 6,000 + 960 VAT, with 2/3 of the VAT (640) and 1.25 % of income tax (75) withheld.
    ($this->sale)(['vat_withheld_cents' => 64000, 'income_tax_withheld_cents' => 7500])->assertCreated();

    expect(($this->business)())->toMatchArray(['cash_cents' => 624500, 'vat_due_cents' => 32000, 'income_tax_cents' => 0])
        ->and(naturalCents($this->s->systemAccount(SystemAccount::IncomeTaxWithheld, $this->s->business)))->toBe(7500);
    ($this->sale)(['vat_withheld_cents' => 97000])->assertUnprocessable();
});

it('lowers the VAT owed with each expense and pays the taxes from their reserve', function () {
    ($this->sale)()->assertCreated();
    $server = $this->s->category('Servidor', ledger: $this->s->business);
    $this->api->postJson("{$this->url}/business-expenses", ['account_id' => $this->cash->id, 'category_id' => $server->id, 'subtotal_cents' => 100000, 'vat_cents' => 16000, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    expect(($this->business)())->toMatchArray(['cash_cents' => 580000, 'vat_due_cents' => 80000, 'month_expenses_cents' => 100000, 'month_profit_cents' => 500000, 'available_cents' => 494000]);

    $this->api->postJson("{$this->url}/tax-payments", ['account_id' => $this->cash->id, 'vat_cents' => 80000, 'income_tax_cents' => 6000, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    expect(($this->business)())->toMatchArray(['cash_cents' => 494000, 'vat_due_cents' => 0, 'income_tax_cents' => 0, 'available_cents' => 494000, 'month_profit_cents' => 500000]);
});

it('draws and contributes with two linked movements and no effect on the profit (TC-009, LIB-04)', function () {
    ($this->sale)()->assertCreated();
    $data = ['business_account_id' => $this->cash->id, 'personal_account_id' => $this->s->checking->id, 'amount_cents' => 180000, 'client_uuid' => (string) Str::uuid()];
    $draw = $this->api->postJson("{$this->url}/owner-draws", $data)->assertCreated()->json('data.id');
    $this->api->postJson("{$this->url}/owner-draws", $data)->assertCreated(); // a retry

    $personal = "/api/ledgers/{$this->s->personal->id}";
    expect(($this->business)())->toMatchArray(['cash_cents' => 516000, 'month_profit_cents' => 600000])
        ->and(naturalCents($this->s->checking))->toBe(380000)
        ->and($this->api->getJson("{$personal}/transactions")->json('data.0'))->toMatchArray(['title' => 'Retiro de mi negocio', 'amount_cents' => 180000, 'direction' => 'in']);

    $this->api->postJson("{$this->url}/transactions/{$draw}/void", [])->assertOk();
    expect(naturalCents($this->s->checking))->toBe(200000)->and(($this->business)()['cash_cents'])->toBe(696000);

    $this->api->postJson("{$this->url}/contributions", [...$data, 'amount_cents' => 50000, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    expect(naturalCents($this->s->checking))->toBe(150000)->and(($this->business)()['cash_cents'])->toBe(746000);
});

it('configures the income tax estimate', function () {
    $this->api->patchJson($this->url, ['income_tax_bp' => 250])->assertOk();
    ($this->sale)()->assertCreated();

    expect(($this->business)())->toMatchArray(['income_tax_bp' => 250, 'income_tax_cents' => 15000]);
});

it('keeps each kind of write in its own ledger', function () {
    $personal = "/api/ledgers/{$this->s->personal->id}";
    $this->api->postJson("{$personal}/sales", ['account_id' => $this->s->checking->id, 'subtotal_cents' => 1, 'vat_cents' => 0, 'client_uuid' => (string) Str::uuid()])->assertForbidden();
    $this->api->postJson("{$this->url}/benefits", ['type' => 'ptu', 'expected_cents' => 1, 'expected_on' => '2026-12-20'])->assertForbidden();
    // An account of the other ledger is not in this ledger's list, even for the same owner (LIB-02).
    ($this->sale)(['account_id' => $this->s->checking->id])->assertUnprocessable()->assertJsonValidationErrors('account_id');
});
