<?php

use App\Enums\AccountType;
use App\Models\Cycle;
use App\Models\Transaction;
use App\Services\Transactions\TransactionService;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->s->confirmTwoFactor();
    $this->url = "/api/ledgers/{$this->s->personal->id}";
    $this->api = signInWithSecondFactor($this->s->user);
    $this->food = $this->s->category('Cenas');
    $this->closing = fn (): ?array => $this->api->getJson("{$this->url}/overview")->assertOk()->json('data.closing');
    $this->review = fn (): ?array => $this->api->getJson("{$this->url}/cycle-closes/pending")->assertOk()->json('data');
    $this->history = fn (): array => $this->api->getJson("{$this->url}/cycle-closes")->assertOk()->json('data');
    $this->close = fn (string $from) => $this->api->postJson("{$this->url}/cycle-closes", ['from' => $from]);
    $this->spend = fn (int $cents, string $on, bool $planned): Transaction => $this->s->record($this->s->compose()->expense($this->s->checking, $this->food, $cents, $on, $planned));
    $this->deposit = fn () => $this->api->postJson("{$this->url}/pay-deposits", ['net_cents' => 785000, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    $this->confirm = fn (?int $cents = null) => $this->api->postJson("{$this->url}/accounts/{$this->s->checking->id}/reconcile", [
        'balance_cents' => $cents ?? naturalCents($this->s->checking), 'reason' => 'Comisión', 'client_uuid' => (string) Str::uuid(),
    ])->assertOk();
});

it('closes the first week after its balances are confirmed (TC-024, TC-026, TC-052)', function () {
    $this->s->opening($this->s->checking, 200000);
    $loan = $this->s->debtAccount($this->s->loan());
    $this->s->opening($loan, 500000);
    ($this->spend)(30000, '2026-12-14', true);
    ($this->spend)(20000, '2026-12-14', false);
    $this->s->record($this->s->composeDebt()->loanPayment($this->s->checking, $loan, 40000, 1000, 160, 0, '2026-12-14'));
    expect(($this->closing)())->toBeNull(); // the week is not over

    $this->travelTo('2026-12-17 18:00:00');
    expect(($this->closing)())->toBeNull(); // payday, but the deposit is not here yet
    ($this->deposit)();

    $week = ['iso_week' => 51, 'iso_year' => 2026, 'from' => '2026-12-10', 'to' => '2026-12-16', 'is_first' => true];
    expect(($this->closing)())->toEqual($week)
        ->and(($this->review)())->toMatchArray([
            ...$week, 'spent_cents' => 50000, 'unplanned_cents' => 20000,
            'debt_paid_cents' => 40000, // what lowered the debt: interest and VAT stay out
            'leftover_cents' => 108840, // 2,000 − 300 − 200 − 411.60, what was free when the pay arrived
            'bank_difference_cents' => 0,
        ]);

    ($this->close)('2026-12-10')->assertUnprocessable()->assertJsonPath('message', 'Antes de cerrar, confirma el saldo de todas tus cuentas.');
    ($this->confirm)(890340); // the bank has 35 less
    ($this->close)('2026-12-10')->assertCreated();

    expect(($this->closing)())->toBeNull()
        ->and(($this->review)())->toBeNull()
        ->and(($this->history)())->toHaveCount(1)
        ->and(($this->history)()[0])->toMatchArray([...$week, 'spent_cents' => 50000, 'leftover_cents' => 108840, 'bank_difference_cents' => 3500])
        ->and(($this->history)()[0])->not->toHaveKey('accounts');
    expect(Cycle::query()->closed()->sole()->snapshot['accounts'])->toEqual([['account_id' => $this->s->checking->id, 'currency' => 'MXN', 'cents' => 890340]]);
});

it('keeps the figures of a closed week and carries later changes to the next one (TC-027, CIE-05)', function () {
    $this->travelTo('2026-12-10 18:00:00');
    $this->s->opening($this->s->checking, 200000);
    ($this->deposit)();
    $this->travelTo('2026-12-14 18:00:00');
    $corrected = ($this->spend)(50000, '2026-12-14', false);
    $voided = ($this->spend)(10000, '2026-12-14', true);
    $this->travelTo('2026-12-17 18:00:00');
    ($this->deposit)();
    ($this->confirm)();
    ($this->close)('2026-12-10')->assertCreated();

    $this->travelTo('2026-12-18 18:00:00');
    $service = app(TransactionService::class);
    $service->amend($corrected, $this->s->compose()->expense($this->s->checking, $this->food, 30000, '2026-12-14', false), 'Era menos');
    $service->void($voided, 'No fue');
    ($this->spend)(7000, '2026-12-18', true);

    $closed = ($this->history)()[0];
    expect($closed)->toMatchArray(['iso_week' => 51, 'is_first' => false, 'spent_cents' => 60000, 'unplanned_cents' => 50000])
        ->and($closed['late'])->toEqual(['spent_cents' => 0, 'unplanned_cents' => 0, 'debt_paid_cents' => 0]);

    $this->travelTo('2026-12-24 18:00:00');
    ($this->deposit)();
    $next = ($this->review)();
    expect($next)->toMatchArray(['iso_week' => 52, 'from' => '2026-12-17', 'to' => '2026-12-23', 'spent_cents' => 7000, 'unplanned_cents' => 0])
        ->and($next['late'])->toEqual(['spent_cents' => -30000, 'unplanned_cents' => -20000, 'debt_paid_cents' => 0]);

    // Once the next week is closed, that change is already accounted for.
    ($this->confirm)();
    ($this->close)('2026-12-17')->assertCreated();
    $this->travelTo('2026-12-31 18:00:00');
    ($this->deposit)();
    expect(($this->review)()['late']['spent_cents'])->toBe(0)
        ->and(array_column(($this->history)(), 'iso_week'))->toBe([52, 51]);
});

it('never rewrites a closed week', function () {
    $this->s->opening($this->s->checking, 200000);
    $this->travelTo('2026-12-17 18:00:00');
    ($this->deposit)();
    ($this->confirm)();
    $id = ($this->close)('2026-12-10')->assertCreated()->json('data.id');

    ($this->close)('2026-12-10')->assertCreated()->assertJsonPath('data.id', $id); // a second tap closes nothing else
    expect(Cycle::query()->closed()->count())->toBe(1);
    expect(fn () => Cycle::query()->findOrFail($id)->update(['snapshot' => ['spent_cents' => 0]]))->toThrow(LogicException::class);
});

it('closes only the week that just ended, after every account is confirmed', function () {
    foreach (['2026-12-10', '2026-12-17'] as $payday) {
        $this->travelTo("{$payday} 18:00:00");
        ($this->deposit)();
    }
    $reserve = $this->s->account('Reserva', AccountType::Savings, forLiving: false);
    $this->travelTo('2026-12-24 18:00:00');
    ($this->deposit)();
    expect(($this->closing)())->toMatchArray(['from' => '2026-12-17', 'to' => '2026-12-23']);

    ($this->close)('2026-12-10')->assertUnprocessable()->assertJsonPath('message', 'Esa semana ya no está por cerrar.');
    ($this->confirm)();
    ($this->close)('2026-12-17')->assertUnprocessable(); // the reserve is still to be confirmed
    $this->api->postJson("{$this->url}/accounts/{$reserve->id}/reconcile", ['balance_cents' => 0, 'client_uuid' => (string) Str::uuid()])->assertOk();
    ($this->close)('2026-12-17')->assertCreated();
});

it('has nothing to close for whoever starts on payday', function () {
    $this->travelTo('2026-12-17 18:00:00');
    $this->s->opening($this->s->checking, 200000, '2026-12-17');
    $card = $this->s->debtAccount($this->s->card());
    $this->s->record($this->s->composeDebt()->cardCharges($card, 1000, 160, 0, '2026-12-03')); // dated on the cut of its statement
    ($this->deposit)();

    expect(($this->closing)())->toBeNull();
});

it('forgets the pending close when the deposit that ended the week is voided (RN-18)', function () {
    $this->s->opening($this->s->checking, 200000);
    $this->travelTo('2026-12-17 18:00:00');
    $deposit = ($this->deposit)()->json('data.id');
    expect(($this->closing)())->not->toBeNull();

    $this->api->postJson("{$this->url}/transactions/{$deposit}/void", [])->assertOk();
    expect(($this->closing)())->toBeNull();
});

it('has no weekly close in the business ledger (LIB-03)', function () {
    $url = "/api/ledgers/{$this->s->business->id}";

    $this->api->postJson("{$url}/cycle-closes", ['from' => '2026-12-10'])->assertForbidden();
    expect($this->api->getJson("{$url}/cycle-closes/pending")->assertOk()->json('data'))->toBeNull()
        ->and($this->api->getJson("{$url}/overview")->assertOk()->json('data.closing'))->toBeNull();
});
