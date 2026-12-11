<?php

use App\Http\Middleware\EnsureTwoFactorConfirmed;
use App\Models\Account;
use App\Models\Category;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\Posting;
use App\Models\User;
use App\Services\Balances\AccountBalanceService;
use App\Services\Cards\CardEnvelopeBook;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/*
 * Feature tests run against the real engine (MariaDB or in-memory SQLite locally, MySQL 8.0 and 8.4 in CI); no DB mocks.
 * Unit tests cover pure logic.
 */
pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/** MXN cents posted to a category by valid transactions. */
function categorySpent(Category $category): int
{
    return (int) Posting::query()->withoutGlobalScopes()
        ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
        ->whereNull('t.voided_at')
        ->where('postings.category_id', $category->id)
        ->sum('postings.amount_mxn_cents');
}

/** What is left in a card's payment envelope. */
function envelopeBalance(Debt $card): int
{
    $envelope = Envelope::query()->withoutGlobalScopes()->where('debt_id', $card->id)->firstOrFail();

    return app(CardEnvelopeBook::class)->available($envelope);
}

/**
 * A PWA session that passed the TOTP challenge (D-06): web guard, same-site request, flag in the session.
 */
function signInWithSecondFactor(User $user): TestCase
{
    return test()->actingAs($user)
        ->withSession([EnsureTwoFactorConfirmed::SESSION_KEY => now()->getTimestamp()])
        ->withHeader('Referer', 'http://localhost:5173');
}

/** What you have for assets, what you owe for liabilities. */
function naturalCents(Account $account): int
{
    return app(AccountBalanceService::class)->naturalCents($account);
}
