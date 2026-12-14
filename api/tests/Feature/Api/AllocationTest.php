<?php

use App\Enums\AccountType;
use App\Models\AllocationRule;
use App\Models\Benefit;
use Illuminate\Support\Str;
use Tests\Support\Scenario;
use Tests\Support\WeekFlow;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->week = new WeekFlow($this->s);
    $this->s->opening($this->s->checking, 400000);
    $this->shares = ['debt_extra' => 4000, 'reserve_transfer' => 2000, 'weekly_cap' => 2000, 'charity' => 1000, 'keep_free' => 1000];
    $this->rules = fn (array $data = []) => $this->week->put('allocation-rules', ['shares' => $this->shares, ...$data]);
    $this->allocate = fn (int $rest) => $this->week->post('allocations', ['rest_cents' => $rest]);
    $this->cents = fn (): array => array_column($this->week->overview('allocation.lines'), 'cents', 'to');
    $this->free = fn (): int => $this->week->overview('free.free_cents');
    $this->inEnvelope = fn (string $type): int => collect($this->week->overview('envelopes'))->where('type', $type)->sum('balance_cents');
});

it('splits what the pay has left after what is committed, to the cent (TC-023, RN-14, NFR-01)', function () {
    $reserve = $this->s->account('Colchón', AccountType::Savings, forLiving: false);
    $this->s->essentialBudget($this->s->named('Súper'), 300000);
    $this->s->scheduled(60000, '2026-12-20');
    ($this->rules)(['reserve_account_id' => $reserve->id])->assertOk();
    expect($this->week->overview('allocation'))->toBeNull(); // there is no pay yet

    $this->week->depositOn('2026-12-17', 785015);
    expect($this->week->overview('allocation'))->toMatchArray([
        'allocated' => false, 'pay_cents' => 785015, 'due_payments_cents' => 60000, 'card_reserve_cents' => 0, 'essential_pending_cents' => 300000,
        'leftover_cents' => 100000, // 4,000 minus the 3,000 that the week before still needed
        'rest_cents' => 425015,
    ]);
    $split = ['debt_extra' => 170006, 'reserve_transfer' => 85003, 'weekly_cap' => 85003, 'charity' => 42502, 'keep_free' => 42501];
    expect(($this->cents)())->toBe($split)->and(($this->free)())->toBe(825015);

    ($this->allocate)(425015)->assertCreated();
    ($this->allocate)(425015)->assertCreated(); // the PC, after the phone
    expect(($this->free)())->toBe(825015 - 170006 - 85003 - 42502)
        ->and(naturalCents($reserve))->toBe(85003)
        ->and(naturalCents($this->s->checking))->toBe(1185015 - 85003)
        ->and(($this->inEnvelope)('debt_extra'))->toBe(170006)
        ->and(($this->inEnvelope)('charity'))->toBe(42502)
        ->and(collect($this->week->overview('categories'))->firstWhere('name', 'Para ti')['weekly_cap_cents'])->toBe(85003)
        ->and($this->week->overview('allocation'))->toMatchArray(['allocated' => true, 'rest_cents' => 425015])
        ->and(($this->cents)())->toBe($split);
});

it('never shares out money that was already spent, nor figures that changed', function () {
    $this->week->depositOn('2026-12-17');
    expect($this->week->overview('allocation.rest_cents'))->toBe(785000);

    $this->week->spend('Casa', 100000, '2026-12-17');
    ($this->allocate)(785000)->assertUnprocessable()->assertJsonPath('message', 'Tus cifras cambiaron desde que abriste el reparto. Revísalo otra vez.');
    expect($this->week->overview('allocation.rest_cents'))->toBe(685000)
        ->and(($this->inEnvelope)('debt_extra'))->toBe(0);
});

it('has nothing to share out when the pay is committed', function () {
    $this->s->scheduled(780000, '2026-12-20');
    $this->s->scheduled(4500, '2026-12-21');
    $this->week->depositOn('2026-12-17');

    expect($this->week->overview('allocation'))->toMatchArray(['rest_cents' => 0])
        ->and(array_sum(($this->cents)()))->toBe(0);
    ($this->allocate)(0)->assertUnprocessable();
});

it('leaves the reserve share free while there is no account for it', function () {
    ($this->rules)()->assertOk();
    $this->week->depositOn('2026-12-17');
    ($this->allocate)(785000)->assertCreated();

    expect($this->week->overview('allocation_rules.reserve_account_id'))->toBeNull()
        ->and(($this->free)())->toBe(1185000 - 314000 - 78500)
        ->and(collect($this->week->overview('allocation.lines'))->firstWhere('to', 'reserve_transfer'))->not->toHaveKey('account_id');
});

it('waits for the exchange rate instead of guessing', function () {
    $dollars = $this->s->account('Dólares', currency: 'USD');
    $this->week->depositOn('2026-12-17');
    expect($this->week->overview('allocation.rest_cents'))->toBeNull()->and($dollars->currency)->toBe('USD');
    ($this->allocate)(785000)->assertUnprocessable();
});

it('suggests the split of the level until the person writes their own (APA-05)', function () {
    $suggested = fn (): array => array_column($this->week->overview('allocation_rules.shares'), 'bp', 'to');
    expect($this->week->overview('allocation_rules.is_suggested'))->toBeTrue()->and($suggested())->toBe(config('solvencia.allocation_by_level.1'));
    $this->s->personal->forceFill(['level' => 2])->save();
    expect($suggested())->toBe(config('solvencia.allocation_by_level.2'));

    ($this->rules)()->assertOk();
    expect($suggested())->toBe($this->shares)->and($this->week->overview('allocation_rules.is_suggested'))->toBeFalse();
    ($this->rules)(['shares' => [...$this->shares, 'charity' => 950]])->assertUnprocessable();
    ($this->rules)(['shares' => [...$this->shares, 'keep_free' => 1100]])->assertUnprocessable()->assertJsonPath('errors.shares.0', 'Los porcentajes tienen que sumar 100.');
    ($this->rules)(['reserve_account_id' => $this->s->checking->id])->assertUnprocessable()->assertJsonValidationErrors('reserve_account_id'); // it is for living
    expect(AllocationRule::query()->withoutGlobalScopes()->count())->toBe(1);
});

it('has suggestions that add up in every level', function () {
    foreach (config('solvencia.allocation_by_level') as $shares) {
        expect(array_sum($shares))->toBe(10000);
    }
});

it('sends a benefit whole to where the level needs it (ONB-03)', function () {
    $reserve = $this->s->account('Colchón', AccountType::Savings, forLiving: false);
    $receive = function (string $to, int $cents): int {
        $benefit = Benefit::create(['ledger_id' => $this->s->personal->id, 'type' => 'aguinaldo', 'expected_cents' => $cents, 'expected_on' => '2026-12-20']);
        $data = ['account_id' => $this->s->checking->id, 'amount_cents' => $cents, 'destination' => $to, 'client_uuid' => (string) Str::uuid()];
        $moved = $this->week->post("benefits/{$benefit->id}/receive", $data)->assertCreated()->json('data.moved_cents');
        $this->week->post("benefits/{$benefit->id}/receive", $data)->assertCreated(); // a retry moves nothing else

        return $moved;
    };

    expect($receive('reserve_transfer', 900000))->toBe(900000)
        ->and(naturalCents($reserve))->toBe(900000)
        ->and(($this->free)())->toBe(400000);

    $this->s->scheduled(500000, '2026-12-16'); // now it is 1,000 short
    expect($receive('debt_extra', 300000))->toBe(200000) // only what is free
        ->and(($this->inEnvelope)('debt_extra'))->toBe(200000)
        ->and(($this->free)())->toBe(0);

    expect($receive('keep_free', 50000))->toBe(0)->and(($this->free)())->toBe(50000);
});

it('splits each sale of the business once its taxes are out (NEG-03)', function () {
    $cash = $this->s->account('Cuenta del negocio', ledger: $this->s->business);
    $url = "/api/ledgers/{$this->s->business->id}";
    $api = signInWithSecondFactor($this->s->user);
    $api->postJson("{$url}/sales", ['account_id' => $cash->id, 'subtotal_cents' => 600000, 'vat_cents' => 96000, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    $split = fn (): array => $this->week->overviewOf($this->s->business)['business']['split'];

    expect($split())->toEqual(['owner_draw_bp' => 3000, 'profit_bp' => 1000, 'base_cents' => 594000, 'draw_cents' => 178200, 'profit_cents' => 59400, 'operation_cents' => 356400, 'drawn_cents' => 0]);

    $api->postJson("{$url}/owner-draws", ['business_account_id' => $cash->id, 'personal_account_id' => $this->s->checking->id, 'amount_cents' => 100000, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    $api->patchJson($url, ['owner_draw_bp' => 5000, 'profit_bp' => 2000])->assertOk();
    expect($split())->toMatchArray(['draw_cents' => 297000, 'profit_cents' => 118800, 'operation_cents' => 178200, 'drawn_cents' => 100000]);
    $api->patchJson($url, ['owner_draw_bp' => 9000, 'profit_bp' => 2000])->assertUnprocessable();
    expect($this->week->overviewOf($this->s->business)['allocation'])->toBeNull();
});
