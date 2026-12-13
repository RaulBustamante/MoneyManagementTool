<?php

use App\Enums\AccountType;
use App\Enums\CategoryKind;
use App\Enums\EnvelopeType;
use App\Models\Account;
use App\Models\FxRate;
use App\Models\Transaction;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->s->confirmTwoFactor();
    $this->s->opening($this->s->checking, 600000);
    $this->url = "/api/ledgers/{$this->s->personal->id}";
    $this->api = signInWithSecondFactor($this->s->user);
    $this->free = fn (): int => $this->api->getJson("{$this->url}/overview")->assertOk()->json('data.free.free_cents');
    $this->spend = fn (array $data) => $this->api->postJson("{$this->url}/expenses", [
        'account_id' => $this->s->checking->id, 'client_uuid' => (string) Str::uuid(), ...$data,
    ]);
});

it('records an expense once even when the request is retried (MOV-01, RN-01)', function () {
    $coffee = $this->s->category('Café de la esquina');
    $data = ['category_id' => $coffee->id, 'amount_cents' => 5500, 'client_uuid' => (string) Str::uuid()];

    $first = ($this->spend)($data)->assertCreated()->json('data.id');
    $second = ($this->spend)($data)->assertCreated()->json('data.id');

    expect($second)->toBe($first)
        ->and(naturalCents($this->s->checking))->toBe(594500)
        ->and(($this->free)())->toBe(594500);
});

it('answers a conflict when the same uuid brings another amount', function () {
    $coffee = $this->s->category('Café de la esquina');
    $data = ['category_id' => $coffee->id, 'amount_cents' => 5500, 'client_uuid' => (string) Str::uuid()];
    ($this->spend)($data)->assertCreated();

    ($this->spend)([...$data, 'amount_cents' => 6500])->assertConflict()->assertJsonPath('code', 'already_recorded');
    expect(naturalCents($this->s->checking))->toBe(594500);
});

it('decides by itself whether it was planned (TC-011, RN-13)', function () {
    $super = $this->s->category('Despensa', essential: true);
    $out = $this->s->category('Cenas', weeklyCapCents: 50000);
    $coffee = $this->s->category('Café de la esquina');
    foreach ([[$super, 64000], [$out, 38000], [$out, 20000], [$coffee, 5500]] as [$category, $cents]) {
        ($this->spend)(['category_id' => $category->id, 'amount_cents' => $cents])->assertCreated();
    }

    expect(Transaction::query()->withoutGlobalScopes()->where('type', 'expense')->orderBy('id')->pluck('planned')->all())
        ->toBe([true, true, false, false]);
});

it('orders the shortcuts by use and remembers the account (TC-049, MOV-02)', function () {
    $wallet = $this->s->account('Efectivo', AccountType::Cash);
    $coffee = $this->s->category('Café de la esquina');
    $super = $this->s->category('Despensa', essential: true);
    foreach (range(1, 5) as $i) {
        ($this->spend)(['category_id' => $coffee->id, 'amount_cents' => 5500, 'account_id' => $wallet->id])->assertCreated();
    }
    foreach (range(1, 2) as $i) {
        ($this->spend)(['category_id' => $super->id, 'amount_cents' => 30000])->assertCreated();
    }

    $categories = collect($this->api->getJson("{$this->url}/overview")->json('data.categories'))->sortByDesc('uses')->values();
    expect($categories[0])->toMatchArray(['name' => 'Café de la esquina', 'uses' => 5, 'last_account_id' => $wallet->id])
        ->and($categories[1])->toMatchArray(['name' => 'Despensa', 'uses' => 2]);
});

it('filters exactly what was not planned (TC-050, MOV-05)', function () {
    $coffee = $this->s->category('Café de la esquina');
    $super = $this->s->category('Despensa', essential: true);
    foreach ([5500, 6000, 7000] as $cents) {
        ($this->spend)(['category_id' => $coffee->id, 'amount_cents' => $cents])->assertCreated();
    }
    ($this->spend)(['category_id' => $super->id, 'amount_cents' => 30000])->assertCreated();

    $rows = $this->api->getJson("{$this->url}/transactions?filter=unplanned")->assertOk()->json('data');
    expect(array_column($rows, 'amount_cents'))->toBe([7000, 6000, 5500])
        ->and($this->api->getJson("{$this->url}/overview")->json('data.spending'))->toBe(['total_cents' => 48500, 'unplanned_cents' => 18500]);
});

it('voids an expense with its reason and stops counting it (TC-018, TC-046)', function () {
    $card = $this->s->card();
    $coffee = $this->s->category('Café de la esquina');
    $id = ($this->spend)(['category_id' => $coffee->id, 'amount_cents' => 50000, 'account_id' => $card->account_id])->assertCreated()->json('data.id');
    expect(($this->free)())->toBe(550000)->and(envelopeBalance($card))->toBe(50000);

    $this->api->postJson("{$this->url}/transactions/{$id}/void", ['reason' => 'Lo regresé'])->assertOk();

    $voided = $this->api->getJson("{$this->url}/transactions?filter=voided")->json('data');
    expect(($this->free)())->toBe(600000)
        ->and(envelopeBalance($card))->toBe(0)
        ->and(naturalCents($this->s->debtAccount($card)))->toBe(0)
        ->and($voided)->toHaveCount(1)
        ->and($voided[0])->toMatchArray(['id' => $id, 'voided' => true, 'void_reason' => 'Lo regresé', 'voidable' => false]);
});

it('edits an old expense and everything recalculates by itself (TC-019)', function () {
    $out = $this->s->category('Cenas', weeklyCapCents: 80000);
    $id = ($this->spend)(['category_id' => $out->id, 'amount_cents' => 30000, 'occurred_on' => '2026-12-11'])->assertCreated()->json('data.id');

    $this->api->putJson("{$this->url}/expenses/{$id}", [
        'account_id' => $this->s->checking->id, 'category_id' => $out->id, 'amount_cents' => 45000, 'occurred_on' => '2026-12-11',
        'planned' => true, 'client_uuid' => (string) Str::uuid(),
    ])->assertOk();

    $overview = $this->api->getJson("{$this->url}/overview")->json('data');
    expect($overview['free']['free_cents'])->toBe(555000)
        ->and(collect($overview['categories'])->firstWhere('name', 'Cenas')['spent_cents'])->toBe(45000)
        ->and($this->api->getJson("{$this->url}/transactions?filter=voided")->json('data.0.void_reason'))->toBe('Corrección');
});

it('keeps a bill paid and its envelope used when the expense that paid it is corrected', function () {
    $bill = $this->s->scheduled(65000, '2026-12-16');
    $envelope = $this->s->envelope('Servicios', EnvelopeType::Goal, 20000);
    $home = $this->s->category('Hogar');
    $id = ($this->spend)(['category_id' => $home->id, 'amount_cents' => 60000, 'scheduled_payment_id' => $bill->id, 'envelope_id' => $envelope->id])->assertCreated()->json('data.id');

    $this->api->putJson("{$this->url}/expenses/{$id}", [
        'account_id' => $this->s->checking->id, 'category_id' => $home->id, 'amount_cents' => 65000, 'planned' => true, 'client_uuid' => (string) Str::uuid(),
    ])->assertOk();

    $overview = $this->api->getJson("{$this->url}/overview")->json('data');
    expect($bill->refresh()->status->value)->toBe('paid')
        ->and($overview['agenda'])->toBe([])
        ->and(collect($overview['envelopes'])->firstWhere('name', 'Servicios')['balance_cents'])->toBe(0)
        ->and($overview['free']['free_cents'])->toBe(535000);
});

it('does not bring a voided movement back by editing it (RN-18)', function () {
    $expense = ['account_id' => $this->s->checking->id, 'category_id' => $this->s->category('Súper')->id, 'amount_cents' => 10000];
    $id = $this->api->postJson("{$this->url}/expenses", [...$expense, 'client_uuid' => (string) Str::uuid()])->assertCreated()->json('data.id');
    $this->api->postJson("{$this->url}/transactions/{$id}/void", [])->assertOk();

    $this->api->putJson("{$this->url}/expenses/{$id}", [...$expense, 'client_uuid' => (string) Str::uuid()])
        ->assertUnprocessable()->assertJsonPath('message', 'Ese movimiento está anulado. Regístralo otra vez si hace falta.');
});

it('moves the cushion to the reserve account and the free amount drops once (TC-045)', function () {
    $reserve = $this->s->account('Reserva', AccountType::Savings, forLiving: false);

    $this->api->postJson("{$this->url}/transfers", ['from_account_id' => $this->s->checking->id, 'to_account_id' => $reserve->id, 'amount_cents' => 78500, 'client_uuid' => (string) Str::uuid()])->assertCreated();

    expect(($this->free)())->toBe(521500)
        ->and(naturalCents($reserve))->toBe(78500)
        ->and($this->api->getJson("{$this->url}/transactions")->json('data.0'))->toMatchArray(['title' => 'De Cuenta de nómina a Reserva', 'amount_cents' => 78500, 'direction' => 'neutral']);
});

it('records an income and a dollar expense with its rate (TC-017, RN-10)', function () {
    $extra = $this->s->category('Ventas de garage', kind: CategoryKind::Income);
    $this->api->postJson("{$this->url}/incomes", ['account_id' => $this->s->checking->id, 'category_id' => $extra->id, 'amount_cents' => 120000, 'client_uuid' => (string) Str::uuid()])->assertCreated();

    $dollars = $this->s->account('Cuenta en dólares', currency: 'USD');
    $games = $this->s->category('Juegos');
    ($this->spend)(['account_id' => $dollars->id, 'category_id' => $games->id, 'amount_cents' => 2000])
        ->assertUnprocessable()->assertJsonPath('message', 'Falta el tipo de cambio de esa moneda. Captúralo en Ajustes y vuelve a intentarlo.');
    $this->api->postJson('/api/fx-rates', ['currency' => 'USD', 'rate' => 18.2])->assertCreated();
    ($this->spend)(['account_id' => $dollars->id, 'category_id' => $games->id, 'amount_cents' => 2000])->assertCreated();

    expect($this->api->getJson("{$this->url}/transactions")->json('data.0'))->toMatchArray([
        'amount_cents' => 36400,
        'original' => ['cents' => 2000, 'currency' => 'USD', 'rate' => '18.200000', 'rate_on' => '2026-12-14', 'source' => 'manual'],
    ]);
});

it('values a dollar account with the rate of the day (TC-044)', function () {
    FxRate::create(['user_id' => $this->s->user->id, 'currency' => 'USD', 'rate' => '17.00', 'rate_on' => '2026-12-10', 'source' => 'manual']);
    $dollars = $this->s->account('Cuenta en dólares', currency: 'USD');
    $this->s->opening($dollars, 10000);
    expect(($this->free)())->toBe(770000);

    $this->api->postJson('/api/fx-rates', ['currency' => 'USD', 'rate' => 18])->assertCreated();

    $overview = $this->api->getJson("{$this->url}/overview")->json('data');
    expect($overview['free']['free_cents'])->toBe(780000)
        ->and($overview['fx'][0])->toMatchArray(['currency' => 'USD', 'rate_on' => '2026-12-14', 'stale' => false])
        ->and(collect($overview['categories'])->firstWhere('system_key', 'fx_difference')['spent_cents'])->toBe(-10000);
});

it('reconciles against the bank with an adjustment, never by typing over (CTA-04)', function () {
    $this->api->postJson("{$this->url}/accounts/{$this->s->checking->id}/reconcile", ['balance_cents' => 596500, 'reason' => 'Comisión', 'client_uuid' => (string) Str::uuid()])->assertOk();

    expect(naturalCents($this->s->checking))->toBe(596500)
        ->and($this->api->getJson("{$this->url}/transactions")->json('data.0'))->toMatchArray(['type' => 'adjustment', 'title' => 'Ajuste de Cuenta de nómina', 'amount_cents' => 3500, 'direction' => 'out', 'note' => 'Comisión']);
});

it('flags balances nobody has checked for a week (MOT-04)', function () {
    $stale = fn (): bool => collect($this->api->getJson("{$this->url}/overview")->json('data.accounts'))->firstWhere('id', $this->s->checking->id)['stale'];
    expect($stale())->toBeFalse();

    $this->travelTo('2026-12-18 18:00:00');
    expect($stale())->toBeTrue();

    $this->api->postJson("{$this->url}/accounts/{$this->s->checking->id}/reconcile", ['balance_cents' => 600000, 'client_uuid' => (string) Str::uuid()])->assertOk();
    expect($stale())->toBeFalse();
});

it('does not close an account that still has money or receives the pay', function () {
    $this->api->patchJson("{$this->url}/accounts/{$this->s->checking->id}", ['archived' => true])
        ->assertUnprocessable()->assertJsonPath('message', 'Solo se puede cerrar cuando está en $0.');

    $wallet = $this->s->account('Efectivo', AccountType::Cash);
    $this->api->patchJson("{$this->url}/accounts/{$wallet->id}", ['archived' => true])->assertOk();
    expect(Account::query()->withoutGlobalScopes()->find($wallet->id)->archived_at)->not->toBeNull();
});

it('explains what is wrong in Spanish', function () {
    ($this->spend)(['category_id' => 999999, 'amount_cents' => 0, 'occurred_on' => '2026-12-15'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.category_id.0', 'Elige la categoría de la lista.')
        ->assertJsonPath('errors.amount_cents.0', 'El monto debe ser 1 o más.')
        ->assertJsonPath('errors.occurred_on.0', 'La fecha no puede ser después del 2026-12-14.');
});

it('pages through the history without repeating rows', function () {
    $coffee = $this->s->category('Café de la esquina');
    foreach (range(1, 60) as $i) {
        $this->s->record($this->s->compose()->expense($this->s->checking, $coffee, 100 + $i, $i % 2 ? '2026-12-13' : '2026-12-12'));
    }

    $first = $this->api->getJson("{$this->url}/transactions")->assertOk()->json();
    $second = $this->api->getJson("{$this->url}/transactions?cursor={$first['next_cursor']}")->assertOk()->json();

    expect($first['data'])->toHaveCount(50)
        ->and($second['data'])->toHaveCount(11)
        ->and(array_intersect(array_column($first['data'], 'id'), array_column($second['data'], 'id')))->toBe([])
        ->and($second['next_cursor'])->toBeNull();
});
