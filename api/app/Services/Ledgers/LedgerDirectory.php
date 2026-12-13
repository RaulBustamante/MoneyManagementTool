<?php

namespace App\Services\Ledgers;

use App\Enums\EnvelopeType;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Models\Account;
use App\Models\Category;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Support\Money;

/**
 * Looks up the accounts, categories and envelopes the engine posts to on its own.
 * Callers pass models they already authorized, so lookups go by explicit ledger. A ledger provisioned
 * before a system key existed gets it on first use.
 */
final class LedgerDirectory
{
    public function systemAccount(int $ledgerId, SystemAccount $key): Account
    {
        return Account::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->firstOrCreate(
            ['ledger_id' => $ledgerId, 'system_key' => $key->value],
            ['type' => $key->type(), 'name' => $key->label(), 'currency' => Money::BASE_CURRENCY],
        );
    }

    public function systemCategory(int $ledgerId, SystemCategory $key): Category
    {
        return Category::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->firstOrCreate(
            ['ledger_id' => $ledgerId, 'system_key' => $key->value],
            ['kind' => $key->kind(), 'name' => $key->label()],
        );
    }

    public function debtFor(Account $account): Debt
    {
        return Debt::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('account_id', $account->id)->firstOrFail();
    }

    public function cardEnvelope(Account $card): Envelope
    {
        return Envelope::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('debt_id', $this->debtFor($card)->id)->firstOrFail();
    }

    /** Income tax estimated on each business sale, set aside until it is paid (NEG-02). */
    public function taxEnvelope(int $ledgerId): Envelope
    {
        return Envelope::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->firstOrCreate(
            ['ledger_id' => $ledgerId, 'type' => EnvelopeType::Tax->value],
            ['name' => 'ISR estimado', 'currency' => Money::BASE_CURRENCY],
        );
    }

    public function ownerOf(int $ledgerId): int
    {
        return (int) Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereKey($ledgerId)->value('user_id');
    }

    public function ledger(int $ledgerId): Ledger
    {
        return Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->findOrFail($ledgerId);
    }
}
