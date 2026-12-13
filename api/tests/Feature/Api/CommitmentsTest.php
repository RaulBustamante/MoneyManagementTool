<?php

use App\Enums\EnvelopeType;
use App\Models\ScheduledPayment;
use App\Services\Agenda\AgendaService;
use App\Services\Debts\InterestEstimator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->s = Scenario::create();
    $this->s->confirmTwoFactor();
    $this->s->opening($this->s->checking, 600000);
    $this->url = "/api/ledgers/{$this->s->personal->id}";
    $this->api = signInWithSecondFactor($this->s->user);
    $this->overview = fn (): array => $this->api->getJson("{$this->url}/overview")->assertOk()->json('data');
    $this->pay = fn (int $debt, array $data) => $this->api->postJson("{$this->url}/debts/{$debt}/payments", [
        'account_id' => $this->s->checking->id, 'client_uuid' => (string) Str::uuid(), ...$data,
    ]);
});

it('estimates what the card will charge (TC-020, COM-07)', function () {
    $estimate = app(InterestEstimator::class)->estimate(500000, '54', 30);
    expect([$estimate->interestCents, $estimate->vatCents, $estimate->totalCents()])->toBe([22500, 3600, 26100]);

    $debt = $this->api->postJson("{$this->url}/debts", ['type' => 'credit_card', 'name' => 'Tarjeta Oro', 'balance_cents' => 500000, 'ordinary_rate' => 54])->assertCreated()->json('data.id');
    expect($this->api->getJson("{$this->url}/debts/{$debt}")->assertOk()->json('data.interest'))
        ->toBe(['days' => 30, 'average_cents' => 500000, 'interest_cents' => 22500, 'vat_cents' => 3600]);
});

it('weighs the average balance by day since the last cut', function () {
    $card = $this->s->card();
    $card->forceFill(['ordinary_rate' => '54'])->save();
    $this->s->opening($this->s->debtAccount($card), 100000, '2026-12-01');
    $this->api->postJson("{$this->url}/debts/{$card->id}/statements", ['cut_on' => '2026-12-04', 'due_on' => '2026-12-24', 'statement_balance_cents' => 100000, 'no_interest_payment_cents' => 100000])->assertCreated();
    $coffee = $this->s->category('Café de la esquina');
    $this->s->record($this->s->compose()->expense($this->s->debtAccount($card), $coffee, 50000, '2026-12-10'));

    // 5-dic to 14-dic: 1,000 during 10 days plus 500 during the last 5 = 1,250 on average.
    expect($this->api->getJson("{$this->url}/debts/{$card->id}")->json('data.interest.average_cents'))->toBe(125000);
});

it('keeps purchases without interest with their count and their end (TC-021, COM-03)', function () {
    $debt = $this->api->postJson("{$this->url}/debts", [
        'type' => 'credit_card', 'name' => 'Tarjeta Oro', 'balance_cents' => 800000,
        'installment_plans' => [['description' => 'Celular', 'total_cents' => 780000, 'months' => 12, 'billed' => 4]],
    ])->assertCreated()->json('data.id');

    $plan = fn (): array => $this->api->getJson("{$this->url}/debts/{$debt}")->json('data.installment_plans.0');
    expect($plan())->toMatchArray(['description' => 'Celular', 'monthly_cents' => 65000, 'billed_count' => 4, 'months' => 12, 'remaining_cents' => 520000]);

    $this->travelTo('2027-01-04 18:00:00');
    $this->api->postJson("{$this->url}/debts/{$debt}/statements", ['cut_on' => '2027-01-03', 'due_on' => '2027-01-15', 'statement_balance_cents' => 345000, 'no_interest_payment_cents' => 345000])->assertCreated();

    expect($plan())->toMatchArray(['billed_count' => 5, 'remaining_cents' => 455000, 'ends_on' => '2027-08-03']);
});

it('records a purchase without interest and only each installment leaves the free amount (TC-042)', function () {
    $card = $this->s->card();
    $phone = $this->s->category('Tecnología');
    $this->api->postJson("{$this->url}/expenses", [
        'account_id' => $card->account_id, 'category_id' => $phone->id, 'amount_cents' => 780000, 'installment_months' => 12, 'note' => 'Celular', 'client_uuid' => (string) Str::uuid(),
    ])->assertCreated();
    expect(($this->overview)()['free']['free_cents'])->toBe(600000)
        ->and(($this->overview)()['spending']['total_cents'])->toBe(65000)
        ->and(naturalCents($this->s->debtAccount($card)))->toBe(780000);

    $this->api->postJson("{$this->url}/debts/{$card->id}/statements", ['cut_on' => '2026-12-14', 'due_on' => '2027-01-04', 'statement_balance_cents' => 780000, 'no_interest_payment_cents' => 65000])->assertCreated();
    expect(($this->overview)()['free']['free_cents'])->toBe(535000);
});

it('groups the agenda and flags what is late (TC-022, COM-05)', function () {
    $this->s->scheduled(30000, '2026-12-12', ['name' => 'Préstamo']);
    $this->s->scheduled(65000, '2026-12-16', ['name' => 'Internet']);
    $this->s->scheduled(42000, '2026-12-21', ['name' => 'Luz']);
    $this->s->scheduled(180000, '2027-01-31', ['name' => 'Predial']);
    $this->s->scheduled(180000, '2027-12-31', ['name' => 'Lejano']);

    $agenda = ($this->overview)()['agenda'];
    expect(array_column($agenda, 'name'))->toBe(['Préstamo', 'Internet', 'Luz', 'Predial'])
        ->and(array_column($agenda, 'overdue'))->toBe([true, false, false, false]);
});

it('repeats a service on its own rhythm and keeps the 31st (TC-048, COM-08)', function () {
    $this->api->postJson("{$this->url}/scheduled-payments", ['name' => 'Luz', 'amount_cents' => 42000, 'due_on' => '2026-12-31', 'recurrence' => 'bimonthly', 'essential' => true])->assertCreated();
    expect(array_column(($this->overview)()['agenda'], 'due_on'))->toBe(['2026-12-31']);

    app(AgendaService::class)->extendAll(CarbonImmutable::parse('2027-04-30'));
    app(AgendaService::class)->extendAll(CarbonImmutable::parse('2027-04-30')); // running it twice adds nothing
    $rows = ScheduledPayment::query()->withoutGlobalScopes()->whereNotNull('series_uuid')->orderBy('due_on')->get();

    expect($rows->map(fn ($p) => $p->due_on->toDateString())->all())->toBe(['2026-12-31', '2027-02-28', '2027-04-30', '2027-06-30'])
        ->and($rows->every(fn ($p) => $p->essential))->toBeTrue();
});

it('changes or ends a series from one payment on', function () {
    $first = $this->api->postJson("{$this->url}/scheduled-payments", ['name' => 'Gimnasio', 'amount_cents' => 40000, 'due_on' => '2026-12-16', 'recurrence' => 'weekly'])->assertCreated()->json('data.id');
    $rows = fn () => collect(($this->overview)()['agenda']);
    expect($rows())->toHaveCount(9);

    $second = $rows()[1]['id'];
    $this->api->patchJson("{$this->url}/scheduled-payments/{$second}", ['amount_cents' => 45000, 'following' => true])->assertOk();
    expect($rows()->pluck('amount_cents')->unique()->values()->all())->toBe([40000, 45000]);

    $this->api->deleteJson("{$this->url}/scheduled-payments/{$second}", ['following' => true])->assertOk();
    expect($rows()->pluck('id')->all())->toBe([$first]);
    app(AgendaService::class)->extendAll(CarbonImmutable::parse('2027-03-01'));
    expect($rows())->toHaveCount(1);
});

it('pays a commitment from the free amount or from an envelope, never both (RN-01, COM-06)', function () {
    $loan = $this->s->loan('Préstamo en línea');
    $this->s->opening($this->s->debtAccount($loan), 450000);
    $due = $this->s->scheduled(30000, '2026-12-16', ['debt_id' => $loan->id]);
    $envelope = $this->s->envelope('Abono extra', EnvelopeType::DebtExtra, 80000);
    expect(($this->overview)()['free']['free_cents'])->toBe(490000); // 6,000 − 300 − 800

    // 300 were already reserved for the installment; the other 500 come out of the envelope.
    ($this->pay)($loan->id, ['amount_cents' => 80000, 'envelope_id' => $envelope->id])->assertCreated();

    $overview = ($this->overview)();
    expect($overview['free']['free_cents'])->toBe(490000)
        ->and($due->refresh()->status->value)->toBe('paid')
        ->and(collect($overview['envelopes'])->firstWhere('id', $envelope->id)['balance_cents'])->toBe(30000)
        ->and(naturalCents($this->s->debtAccount($loan)))->toBe(370000);
});

it('splits a loan payment as its receipt says (TC-008)', function () {
    $loan = $this->s->loan();
    $this->s->opening($this->s->debtAccount($loan), 1000000);
    $uuid = (string) Str::uuid();
    $data = ['amount_cents' => 100000, 'interest_cents' => 17241, 'vat_cents' => 2759, 'client_uuid' => $uuid];
    ($this->pay)($loan->id, $data)->assertCreated();
    ($this->pay)($loan->id, $data)->assertCreated(); // a retry records nothing new

    expect(naturalCents($this->s->debtAccount($loan)))->toBe(920000)
        ->and(naturalCents($this->s->checking))->toBe(500000)
        ->and($this->api->getJson("{$this->url}/transactions")->json('data.0.parts'))->toBe([['name' => 'Intereses', 'cents' => 17241], ['name' => 'IVA de intereses', 'cents' => 2759]]);
    ($this->pay)($loan->id, ['amount_cents' => 10000, 'interest_cents' => 20000])
        ->assertUnprocessable()->assertJsonPath('message', 'Los intereses, el IVA y el seguro no pueden sumar más que el pago.');
});

it('registers a loan that just arrived as debt, not income, with its first installment (TC-007)', function () {
    $this->api->postJson("{$this->url}/debts", [
        'type' => 'family', 'name' => 'Préstamo de un primo', 'balance_cents' => 300000, 'received_into_account_id' => $this->s->checking->id,
        'installment_cents' => 50000, 'next_due_on' => '2026-12-16', 'recurrence' => 'monthly', 'installment_total' => 6,
    ])->assertCreated();

    $overview = ($this->overview)();
    expect(naturalCents($this->s->checking))->toBe(900000)
        ->and($overview['debts'][0])->toMatchArray(['balance_cents' => 300000, 'balance_is_estimate' => true])
        ->and($overview['agenda'][0])->toMatchArray(['amount_cents' => 50000, 'essential' => true, 'sequence' => 1, 'sequence_total' => 6])
        ->and(collect($overview['categories'])->where('kind', 'income')->sum('spent_cents'))->toBe(0);
});

it('pays the card without counting it twice (TC-004, TC-041)', function () {
    $card = $this->s->card('Tarjeta Oro');
    $this->s->opening($this->s->debtAccount($card), 125000);
    $this->api->postJson("{$this->url}/debts/{$card->id}/statements", ['cut_on' => '2026-12-12', 'due_on' => '2026-12-15', 'statement_balance_cents' => 125000, 'no_interest_payment_cents' => 125000, 'minimum_payment_cents' => 20000, 'credit_limit_cents' => 1000000])->assertCreated();
    $dinner = $this->s->category('Cenas');
    $this->api->postJson("{$this->url}/expenses", ['account_id' => $card->account_id, 'category_id' => $dinner->id, 'amount_cents' => 50000, 'client_uuid' => (string) Str::uuid()])->assertCreated();
    expect(($this->overview)()['free'])->toMatchArray(['card_reserve_cents' => 175000, 'free_cents' => 425000]);

    ($this->pay)($card->id, ['amount_cents' => 125000])->assertCreated();
    expect(($this->overview)()['free']['free_cents'])->toBe(425000);
    ($this->pay)($card->id, ['amount_cents' => 50000])->assertCreated();

    expect(($this->overview)()['free'])->toMatchArray(['card_reserve_cents' => 0, 'free_cents' => 425000])
        ->and(($this->overview)()['agenda'])->toBe([])
        ->and($this->api->getJson("{$this->url}/debts/{$card->id}")->json('data.available_cents'))->toBe(1000000);
});

it('plans less than the full statement and shows both figures (COM-02)', function () {
    $card = $this->s->card('Tarjeta Oro');
    $this->s->opening($this->s->debtAccount($card), 625000, '2026-12-01');
    $statement = $this->api->postJson("{$this->url}/debts/{$card->id}/statements", ['cut_on' => '2026-12-03', 'due_on' => '2026-12-15', 'statement_balance_cents' => 625000, 'no_interest_payment_cents' => 625000, 'planned_payment_cents' => 125000])->assertCreated()->json('data.id');
    expect(($this->overview)()['agenda'][0])->toMatchArray(['name' => 'Tarjeta Oro', 'amount_cents' => 125000, 'no_interest_cents' => 625000, 'is_statement' => true]);

    $this->api->putJson("{$this->url}/debts/{$card->id}/statements/{$statement}", ['due_on' => '2026-12-15', 'statement_balance_cents' => 645000, 'no_interest_payment_cents' => 645000, 'interest_cents' => 17241, 'interest_vat_cents' => 2759])->assertOk();
    expect(($this->overview)()['agenda'][0]['amount_cents'])->toBe(645000)
        ->and(naturalCents($this->s->debtAccount($card)))->toBe(645000); // the charges are booked on the cut (TC-043)

    $this->api->postJson("{$this->url}/debts/{$card->id}/statements", ['cut_on' => '2026-12-03', 'due_on' => '2026-12-15', 'statement_balance_cents' => 1, 'no_interest_payment_cents' => 1])
        ->assertUnprocessable()->assertJsonPath('errors.cut_on.0', 'Ese corte ya está capturado. Corrígelo en lugar de repetirlo.');
});

it('does not book again the charges a balance copied from the bank already includes (COM-07, TC-043)', function () {
    $card = $this->s->card('Tarjeta Oro');
    $this->s->opening($this->s->debtAccount($card), 894000); // seen in the bank today, after the cut
    $this->api->postJson("{$this->url}/debts/{$card->id}/statements", ['cut_on' => '2026-12-03', 'due_on' => '2026-12-15', 'statement_balance_cents' => 625000, 'no_interest_payment_cents' => 625000, 'interest_cents' => 17241, 'interest_vat_cents' => 2759])->assertCreated();

    expect(naturalCents($this->s->debtAccount($card)))->toBe(894000);
});

it('closes a debt only when nothing is owed', function () {
    $loan = $this->s->loan();
    $this->s->opening($this->s->debtAccount($loan), 50000);
    $this->api->patchJson("{$this->url}/debts/{$loan->id}", ['archived' => true])->assertUnprocessable();

    ($this->pay)($loan->id, ['amount_cents' => 50000])->assertCreated();
    $this->api->patchJson("{$this->url}/debts/{$loan->id}", ['archived' => true])->assertOk();
    expect(($this->overview)()['debts'])->toBe([]);
});
