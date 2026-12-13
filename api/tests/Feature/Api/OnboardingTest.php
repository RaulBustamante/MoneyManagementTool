<?php

use App\Models\Invitation;
use App\Models\User;
use App\Services\Ledgers\LedgerProvisioner;
use Illuminate\Support\Str;

beforeEach(fn () => $this->travelTo('2026-12-14 18:00:00')); // noon in Mexico

/** A person who just registered: ledgers with their starting categories and nothing else. */
function newcomer(): array
{
    $user = User::factory()->create(['timezone' => 'America/Tijuana']);
    $ledgers = app(LedgerProvisioner::class)->provision($user);
    $user->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();

    return [$user, "/api/ledgers/{$ledgers['personal']->id}", "/api/ledgers/{$ledgers['business']->id}"];
}

it('builds the Foto de hoy with real records and resumes where it was left (TC-047)', function () {
    [$user, $url] = newcomer();
    $api = signInWithSecondFactor($user);

    $bank = $api->postJson("$url/accounts", ['type' => 'debit', 'name' => 'Banco Norte', 'for_living' => true, 'liquid' => true, 'balance_cents' => 520000])->assertCreated()->json('data.id');
    $api->putJson("$url/pay-schedule", ['weekday' => 4, 'expected_net_cents' => 785000, 'account_id' => $bank])->assertOk();
    $api->postJson("$url/accounts", ['type' => 'cash', 'name' => 'Efectivo', 'for_living' => true, 'balance_cents' => 80000])->assertCreated();
    $api->patchJson($url, ['setup_step' => 3])->assertOk();

    // Closing the app here and coming back finds step 3 and everything captured so far.
    $halfway = $api->getJson("$url/overview")->assertOk()->json('data');
    expect($halfway['ledger'])->toMatchArray(['setup_step' => 3, 'setup_completed' => false])
        ->and($halfway['accounts'])->toHaveCount(2)
        ->and($halfway['pay'])->toMatchArray(['weekday' => 4, 'expected_net_cents' => 785000, 'account_id' => $bank, 'following_payday' => '2026-12-24']);

    $api->postJson("$url/debts", [
        'type' => 'fintech', 'name' => 'Préstamo en línea', 'balance_cents' => 450000, 'ordinary_rate' => 60,
        'installment_cents' => 30000, 'next_due_on' => '2026-12-16', 'recurrence' => 'weekly', 'installment_number' => 15, 'installment_total' => 30,
    ])->assertCreated();
    $api->postJson("$url/scheduled-payments", ['name' => 'Internet', 'amount_cents' => 65000, 'due_on' => '2026-12-16', 'recurrence' => 'monthly', 'essential' => true])->assertCreated();
    $super = collect($halfway['categories'])->firstWhere('name', 'Súper');
    $api->patchJson("$url/categories/{$super['id']}", ['weekly_budget_cents' => 140000])->assertOk();
    $api->patchJson($url, ['setup_step' => 5, 'setup_completed' => true])->assertOk();

    $done = $api->getJson("$url/overview")->assertOk()->json('data');
    expect($done['ledger']['setup_completed'])->toBeTrue()
        // 6,000 − (650 + 300) − 1,400 = 3,650
        ->and($done['free'])->toMatchArray(['living_cents' => 600000, 'due_payments_cents' => 95000, 'essential_pending_cents' => 140000, 'free_cents' => 365000])
        ->and($done['cycle'])->toMatchArray(['next_payday' => '2026-12-17', 'is_payday_today' => false, 'iso_week' => 51]);
});

it('opens balances against the opening equity, so net worth starts right (RN-21)', function () {
    [$user, $url] = newcomer();
    signInWithSecondFactor($user)->postJson("$url/accounts", ['type' => 'savings', 'name' => 'Reserva', 'balance_cents' => 950000])->assertCreated();

    $rows = signInWithSecondFactor($user)->getJson("$url/transactions")->assertOk()->json('data');
    expect($rows)->toHaveCount(1)
        ->and($rows[0])->toMatchArray(['type' => 'opening_balance', 'title' => 'Saldo inicial: Reserva', 'amount_cents' => 950000, 'voidable' => false]);
});

it('keeps the time zone of the browser that registered (D-16)', function () {
    $token = Str::random(48);
    Invitation::create(['email' => 'ana@example.com', 'token_hash' => Invitation::hashToken($token), 'expires_at' => now()->addDay()]);
    $form = ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'Una-clave-larga-2026', 'password_confirmation' => 'Una-clave-larga-2026', 'invitation' => $token];

    $this->postJson('/register', [...$form, 'timezone' => 'Marte/Olympus'])->assertUnprocessable()->assertJsonValidationErrors('timezone');
    $this->postJson('/register', [...$form, 'timezone' => 'America/Tijuana'])->assertCreated();

    expect(User::query()->where('email', 'ana@example.com')->value('timezone'))->toBe('America/Tijuana');
});

it('uses the owner day, not the server day, at the edge of midnight (NFR-08)', function () {
    $this->travelTo('2026-12-18 05:30:00'); // UTC Friday, still Thursday 21:30 in Tijuana
    [$user, $url] = newcomer();

    expect(signInWithSecondFactor($user)->getJson("$url/overview")->json('data.today'))->toBe('2026-12-17');
});
