<?php

use App\Enums\AccountType;
use App\Enums\CategoryKind;
use App\Enums\DebtType;
use App\Enums\SystemCategory;
use App\Models\UdiValue;
use App\Services\Ledgers\DebtService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

/** @param  array<string, string>  $days  "dd-mm-yyyy" => value, as the Diario Oficial answers */
function udiAnswers(array $days): void
{
    Http::fake(['sidof.segob.gob.mx/*' => Http::response([
        'messageCode' => 200,
        'response' => 'OK',
        'ListaIndicadores' => array_map(
            fn (string $value, string $day): array => ['codIndicador' => 2, 'codTipoIndicador' => 159, 'fecha' => $day, 'valor' => $value],
            $days, array_keys($days),
        ),
    ])]);
}

beforeEach(function () {
    $this->travelTo('2026-12-16 18:00:00');
    $s = $this->s = Scenario::create();
    $this->week = new WeekFlow($s);
    $this->api = fn () => signInWithSecondFactor($s->user);
    $this->url = "/api/ledgers/{$s->personal->id}";
    $this->wealth = fn (): array => ($this->api)()->getJson("{$this->url}/wealth")->assertOk()->json('data');
});

it('tells what an investment earned before and after inflation, with its market value (INV-01)', function () {
    $s = $this->s;
    UdiValue::create(['value_on' => '2026-01-02', 'value' => '8.500000']);
    UdiValue::create(['value_on' => '2026-12-15', 'value' => '8.983470']);
    $fund = $s->account('Fondo indexado', AccountType::Investment, forLiving: false, liquid: false);
    $s->opening($fund, 1000000, '2026-01-02');

    ($this->api)()->postJson("{$this->url}/accounts/{$fund->id}/value", ['value_cents' => 1100000, 'client_uuid' => (string) Str::uuid()])->assertOk();

    // 10 % more pesos, but the UDI went up 5.7 %: 4.1 % more of what they buy.
    $investments = ($this->wealth)()['investments'];
    expect($investments)->toHaveCount(1)
        ->and($investments[0])->toMatchArray([
            'id' => $fund->id, 'name' => 'Fondo indexado', 'type' => 'investment', 'institution' => null, 'deductible' => false,
            'value_cents' => 1100000, 'contributed_cents' => 1000000, 'gain_cents' => 100000,
            'nominal_percent' => 10, 'real_percent' => 4.1, 'since' => '2026-01-02', 'valued_on' => '2026-12-16',
        ]);
    ($this->api)()->postJson("{$this->url}/accounts/{$s->checking->id}/value", ['value_cents' => 100, 'client_uuid' => (string) Str::uuid()])
        ->assertUnprocessable()->assertJsonFragment(['message' => 'El valor de mercado se captura en cuentas de inversión, retiro o vivienda en pesos.']);
});

it('opens retirement and housing accounts outside the money to live on (INV-02)', function () {
    $id = ($this->api)()->postJson("{$this->url}/accounts", ['type' => 'retirement', 'name' => 'Afore', 'balance_cents' => 25000000, 'for_living' => true, 'liquid' => true, 'deductible' => true])
        ->assertCreated()->json('data.id');
    ($this->api)()->postJson("{$this->url}/accounts", ['type' => 'housing', 'name' => 'Subcuenta de vivienda', 'balance_cents' => 9000000, 'deductible' => true])->assertCreated();

    $accounts = collect($this->week->overview('accounts'))->keyBy('name');
    expect($accounts['Afore'])->toMatchArray(['type' => 'retirement', 'for_living' => false, 'liquid' => false, 'deductible' => true])
        ->and($accounts['Subcuenta de vivienda'])->toMatchArray(['type' => 'housing', 'for_living' => false, 'liquid' => false, 'deductible' => false]);

    $sheet = ($this->api)()->getJson("{$this->url}/statements?month=2026-12")->json('data.balance_sheet.assets');
    expect(array_column($sheet, 'cents', 'group'))->toMatchArray(['retirement' => 25000000, 'housing' => 9000000]);
    expect(collect(($this->wealth)()['investments'])->firstWhere('id', $id))->toMatchArray(['contributed_cents' => 25000000, 'gain_cents' => 0]);
});

it('adds up the deductible retirement contributions of the year against their cap (INV-07)', function () {
    $s = $this->s;
    $s->opening($s->checking, 5000000, '2026-09-01');
    $ppr = $s->account('PPR', AccountType::Retirement, forLiving: false, liquid: false);
    $ppr->forceFill(['deductible' => true])->save();
    $s->record($s->compose()->income($s->checking, $s->salary, 1000000, '2026-10-01'));
    foreach (['2026-10-05', '2026-11-05', '2026-12-05'] as $on) {
        $s->record($s->compose()->transfer($s->checking, $ppr, 20000, $on));
    }

    expect(($this->wealth)()['retirement'])->toBe([
        'year' => 2026, 'deductible_cents' => 60000, 'income_cents' => 1000000, 'cap_cents' => 100000,
        'uma_cap_cents' => 21397320, 'left_cents' => 40000, 'months' => 3,
    ]);
});

it('suggests what to put in each week to reach a wealth goal on time (INV-03)', function () {
    $s = $this->s;
    $lot = $s->account('Ahorro terreno', AccountType::Savings, forLiving: false, liquid: false);
    $s->opening($lot, 200000);
    ($this->api)()->postJson("{$this->url}/wealth-goals", ['name' => 'Enganche del terreno', 'account_id' => $lot->id, 'target_cents' => 1000000, 'target_on' => '2027-03-17'])->assertCreated();
    ($this->api)()->postJson("/api/ledgers/{$s->business->id}/wealth-goals", ['name' => 'X', 'account_id' => $lot->id, 'target_cents' => 100])->assertForbidden();

    // 91 days are 13 weeks: 800,000 missing.
    expect(($this->wealth)()['goals'][0])->toMatchArray([
        'name' => 'Enganche del terreno', 'account' => 'Ahorro terreno', 'saved_cents' => 200000, 'percent' => 20, 'weekly_cents' => 61539, 'reached' => false,
    ]);
});

it('marks a debt productive only while it passes the four conditions (INV-04)', function () {
    $s = $this->s;
    $debt = app(DebtService::class)->open($s->personal, DebtType::Loan, 'Crédito del local', ['cat' => '10']);
    $s->opening($s->debtAccount($debt), 5000000);
    $numbers = ['income_cents' => 125000, 'payment_cents' => 100000, 'return_percent' => 12, 'cost_percent' => 10, 'buffer_cents' => 600000];

    ($this->api)()->postJson("{$this->url}/debts/{$debt->id}/review", $numbers)->assertOk()
        ->assertJsonPath('data.productive', true);
    ($this->api)()->postJson("{$this->url}/debts/{$debt->id}/review", [...$numbers, 'buffer_cents' => 500000])->assertOk()
        ->assertJsonPath('data.productive', false)
        ->assertJsonPath('data.conditions', ['income' => true, 'return' => true, 'coverage' => true, 'worst_case' => false]);

    expect(($this->wealth)()['debts'][0])->toMatchArray(['id' => $debt->id, 'owed_cents' => 5000000, 'productive' => false, 'checked_on' => '2026-12-16']);
});

it('measures passive income by source against the essential cost (INV-06)', function () {
    $s = $this->s;
    $s->essentialBudget($s->named('Súper'), 210000);
    $s->opening($s->checking, 100000, '2026-11-01');
    $rent = $s->category('Rentas', kind: CategoryKind::Income);
    ($this->api)()->patchJson("{$this->url}/categories/{$rent->id}", ['passive' => true])->assertOk();
    $s->record($s->compose()->income($s->checking, $rent->refresh(), 300000, '2026-11-10'));
    $s->record($s->compose()->income($s->checking, $s->named('Ingreso extra'), 900000, '2026-11-12'));

    $passive = ($this->wealth)()['passive'];

    expect($passive)->toMatchArray(['monthly_cents' => 300000, 'months' => 1, 'sources' => [['id' => $rent->id, 'name' => 'Rentas', 'monthly_cents' => 300000]]])
        ->and($passive['crossing_percent'])->toBe(intdiv(300000 * 100, $passive['essential_monthly_cents']));
});

it('climbs levels 5 to 8 from the data (NIV-01, Fase 3)', function () {
    $s = $this->s;
    $level = fn (): array => $this->week->overview('level');
    $s->personal->forceFill(['setup_completed_at' => now(), 'level' => 4])->save();
    $s->essentialBudget($s->named('Súper'), 210000); // 300 a day
    $s->opening($s->account('Colchón', AccountType::Savings, forLiving: false), 2700000, '2026-09-01'); // 90 days
    $s->opening($s->checking, 5000000, '2026-09-01');
    $ppr = $s->account('PPR', AccountType::Retirement, forLiving: false, liquid: false);
    $ppr->forceFill(['deductible' => true])->save();
    foreach (['2026-10-05', '2026-11-05', '2026-12-05'] as $on) {
        $s->record($s->compose()->transfer($s->checking, $ppr, 20000, $on));
    }

    expect($level())->toMatchArray(['current' => 6, 'top' => false])
        ->and($level()['future'])->toMatchArray(['retirement_months' => 3, 'business_months' => 0]);

    $till = $s->account('Caja', ledger: $s->business);
    $sales = $s->systemCategory(SystemCategory::Sales, $s->business);
    foreach (['09', '10', '11'] as $month) {
        $s->record($s->composeBusiness()->businessSale($till, $sales, 500000, 80000, "2026-{$month}-10"));
        $s->record($s->composeBusiness()->ownerDraw($till, $s->checking, 100000, "2026-{$month}-20"));
    }
    expect($level())->toMatchArray(['current' => 7])
        ->and($level()['future'])->toMatchArray(['business_months' => 3, 'goal' => null]);

    $down = $s->account('Enganche', AccountType::Savings, forLiving: false, liquid: false);
    $s->opening($down, 1000000);
    ($this->api)()->postJson("{$this->url}/wealth-goals", ['name' => 'Terreno', 'account_id' => $down->id, 'target_cents' => 1000000])->assertCreated();
    expect($level())->toMatchArray(['current' => 8, 'top' => false]);

    $rent = $s->category('Rentas', kind: CategoryKind::Income);
    $rent->forceFill(['passive' => true])->save();
    $s->record($s->compose()->income($s->checking, $rent, 3000000, '2026-11-15'));
    expect($level())->toMatchArray(['current' => 8, 'top' => true, 'recover' => null]);
});

it('keeps the UDI of each day from the Diario Oficial (INV-01)', function () {
    udiAnswers(['15-12-2026' => '8.983470', '16-12-2026' => '8.984210', '14-12-2026' => 'N/E']);

    $this->artisan('solvencia:udi', ['--since' => '2026-12-14'])->assertSuccessful();

    expect(UdiValue::query()->orderBy('value_on')->pluck('value', 'value_on')->map(fn ($value) => (string) $value)->all())
        ->toBe(['2026-12-15' => '8.983470', '2026-12-16' => '8.984210'])
        ->and(($this->wealth)()['udi'])->toBe(['on' => '2026-12-16', 'value' => '8.984210']);
});
