<?php

use App\Enums\AccountType;
use App\Enums\EnvelopeType;
use App\Models\Benefit;
use App\Models\CardStatement;
use App\Models\Client;
use App\Models\Transaction;
use App\Models\WealthGoal;
use App\Models\WishItem;
use App\Services\Cards\StatementData;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->travelTo('2026-12-14 18:00:00');
    $this->ana = Scenario::create();
    $this->ana->confirmTwoFactor();
    $this->beto = Scenario::create();
    $this->beto->confirmTwoFactor();

    // One of everything that belongs to Ana.
    $this->ana->opening($this->ana->checking, 600000);
    $card = $this->ana->card();
    $this->ana->statement($card, new StatementData('2026-12-03', '2026-12-15', 125000, 125000));
    $expense = $this->ana->record($this->ana->compose()->expense($this->ana->checking, $this->ana->category('Cenas'), 10000, '2026-12-14'));
    $this->ids = [
        'ledger' => $this->ana->personal->id,
        'account' => $this->ana->account('Efectivo', AccountType::Cash)->id,
        'category' => $this->ana->category('Café de la esquina')->id,
        'transaction' => $expense->id,
        'debt' => $card->id,
        'statement' => CardStatement::query()->withoutGlobalScopes()->where('debt_id', $card->id)->value('id'),
        'scheduledPayment' => $this->ana->scheduled(65000, '2026-12-16')->id,
        'envelope' => $this->ana->envelope('Viaje', EnvelopeType::Goal, 10000)->id,
        'benefit' => Benefit::create(['ledger_id' => $this->ana->personal->id, 'type' => 'ptu', 'expected_cents' => 100, 'expected_on' => '2026-12-20'])->id,
        'wishItem' => WishItem::create(['ledger_id' => $this->ana->personal->id, 'description' => 'Audífonos', 'amount_cents' => 100])->id,
        // In the same ledger as the rest, so every route reaches its own checks (the app keeps clients in the business).
        'client' => Client::create(['ledger_id' => $this->ana->personal->id, 'name' => 'Cliente', 'started_on' => '2026-12-01'])->id,
        'wealthGoal' => WealthGoal::create(['ledger_id' => $this->ana->personal->id, 'account_id' => $this->ana->checking->id, 'name' => 'Terreno', 'target_cents' => 100])->id,
    ];
    $this->routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/') && str_contains($r->uri(), '{'));
});

it('hides every record of another person on every route (TC-033, NFR-05)', function () {
    $before = Transaction::query()->withoutGlobalScopes()->count();
    expect($this->routes->count())->toBeGreaterThan(35);

    foreach ($this->routes as $route) {
        $uri = preg_replace_callback('/\{(\w+)\}/', fn ($m) => $this->ids[$m[1]], $route->uri());
        $method = $route->methods()[0];
        $status = signInWithSecondFactor($this->beto->user)->json($method, "/{$uri}", [])->status();
        expect($status)->toBeIn([403, 404], "{$method} {$uri}");
    }
    expect(Transaction::query()->withoutGlobalScopes()->count())->toBe($before);
});

it('does not reach the records of another person through an own ledger', function () {
    foreach ($this->routes->filter(fn ($r) => str_contains($r->uri(), '{ledger}') && substr_count($r->uri(), '{') > 1) as $route) {
        $ids = ['ledger' => $this->beto->personal->id] + $this->ids;
        $uri = preg_replace_callback('/\{(\w+)\}/', fn ($m) => $ids[$m[1]], $route->uri());
        $method = $route->methods()[0];
        expect(signInWithSecondFactor($this->beto->user)->json($method, "/{$uri}", [])->status())->toBe(404, "{$method} {$uri}");
    }
});

it('refuses ids of another person inside the body', function () {
    $url = "/api/ledgers/{$this->beto->personal->id}";
    $api = signInWithSecondFactor($this->beto->user);
    $own = ['account_id' => $this->beto->checking->id, 'category_id' => $this->beto->category('Cenas')->id, 'amount_cents' => 100, 'client_uuid' => (string) Str::uuid()];

    foreach (['account_id' => 'account', 'category_id' => 'category', 'scheduled_payment_id' => 'scheduledPayment', 'envelope_id' => 'envelope', 'wish_item_id' => 'wishItem'] as $field => $record) {
        $api->postJson("$url/expenses", [...$own, $field => $this->ids[$record]])->assertUnprocessable()->assertJsonValidationErrors($field);
    }
    $api->postJson("$url/transfers", ['from_account_id' => $this->beto->checking->id, 'to_account_id' => $this->ids['account'], 'amount_cents' => 100, 'client_uuid' => (string) Str::uuid()])
        ->assertUnprocessable()->assertJsonValidationErrors('to_account_id');
    $api->putJson("$url/pay-schedule", ['weekday' => 4, 'expected_net_cents' => 100, 'account_id' => $this->ids['account']])->assertUnprocessable();
    $api->postJson("$url/pay-deposits", ['net_cents' => 100, 'client_uuid' => (string) Str::uuid(), 'deductions' => [['scheduled_payment_id' => $this->ids['scheduledPayment'], 'capital_cents' => 1, 'interest_cents' => 0]]])->assertUnprocessable();
    $api->postJson("/api/ledgers/{$this->beto->business->id}/owner-draws", [
        'business_account_id' => $this->beto->account('Caja', ledger: $this->beto->business)->id, 'personal_account_id' => $this->ids['account'], 'amount_cents' => 100, 'client_uuid' => (string) Str::uuid(),
    ])->assertUnprocessable()->assertJsonValidationErrors('personal_account_id');
});

it('never answers data without a confirmed second factor (NFR-03)', function () {
    foreach ($this->routes as $route) {
        $uri = preg_replace_callback('/\{(\w+)\}/', fn ($m) => $this->ids[$m[1]], $route->uri());
        $status = test()->actingAs($this->ana->user)->withHeader('Referer', 'http://localhost:5173')->json($route->methods()[0], "/{$uri}", [])->status();
        expect($status)->toBe(403, $uri);
    }
});
