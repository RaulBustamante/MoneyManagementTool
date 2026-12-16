<?php

namespace App\Services\Accounts;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Ledger;
use App\Models\PaySchedule;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Balances\AccountBalanceService;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Illuminate\Support\Facades\DB;

final class AccountService
{
    public function __construct(
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
        private readonly AccountBalanceService $_balances,
    ) {}

    /**
     * Opens an account with what it holds today, booked against "Patrimonio inicial" (ONB-02, RN-21).
     *
     * A long-term account (an investment, a retirement or a housing account) is never money to live on
     * nor part of the reserve; only a retirement one can be deductible (INV-02, INV-07).
     *
     * @param  array{type: string, name: string, currency?: string, for_living?: bool, liquid?: bool, deductible?: bool, institution?: string|null}  $details
     */
    public function open(Ledger $ledger, array $details, int $openingCents, string $on): Account
    {
        return DB::transaction(function () use ($ledger, $details, $openingCents, $on): Account {
            $type = AccountType::from($details['type']);
            $longTerm = $type->isLongTerm();
            $account = Account::create([
                'ledger_id' => $ledger->id,
                'type' => $type,
                'name' => $details['name'],
                'currency' => $details['currency'] ?? 'MXN',
                'for_living' => ! $longTerm && ($details['for_living'] ?? false),
                'liquid' => ! $longTerm && ($details['liquid'] ?? false),
                'deductible' => $type === AccountType::Retirement && ($details['deductible'] ?? false),
                'institution' => $details['institution'] ?? null,
                'balance_confirmed_on' => $on,
            ]);
            if ($openingCents !== 0) {
                $this->_transactions->record($this->_composer->openingBalance($account, $openingCents, $on));
            }

            return $account;
        });
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function update(Account $account, array $changes): Account
    {
        if ($account->system_key !== null || $account->type->isLiability()) {
            throw new \DomainException('This operation needs an asset account (cash, debit, savings).');
        }
        $editable = $account->type->isLongTerm() ? ['name', 'institution'] : ['name', 'institution', 'for_living', 'liquid'];
        if ($account->type === AccountType::Retirement) {
            $editable[] = 'deductible';
        }
        $account->fill(array_intersect_key($changes, array_flip($editable)));
        if (array_key_exists('archived', $changes)) {
            if ($changes['archived']) {
                $this->assertClosable($account);
            }
            $account->archived_at = $changes['archived'] ? now() : null;
        }
        $account->save();

        return $account;
    }

    /**
     * CTA-04: the owner says what the bank shows. A difference is booked as an adjustment with its
     * reason; a match only confirms the balance. Returns the adjustment, if there was one.
     */
    public function reconcile(Account $account, int $actualNaturalCents, string $on, ?string $reason, string $clientUuid): ?Transaction
    {
        return DB::transaction(function () use ($account, $actualNaturalCents, $on, $reason, $clientUuid): ?Transaction {
            $difference = $actualNaturalCents - $this->_balances->naturalCents($account);
            $adjustment = $difference === 0
                ? null
                : $this->_transactions->record($this->_composer->adjustment($account, $difference, $on, $reason, $clientUuid));
            $account->forceFill(['balance_confirmed_on' => $on])->save();

            return $adjustment;
        });
    }

    /**
     * INV-01: what a long-term account is worth today, from its statement. The difference is what it
     * earned or lost, not money put in or taken out.
     */
    public function revalue(Account $account, int $valueCents, string $on, string $clientUuid): ?Transaction
    {
        return DB::transaction(function () use ($account, $valueCents, $on, $clientUuid): ?Transaction {
            $draft = $this->_composer->valuation($account, $valueCents, $on, $clientUuid);
            $valuation = $draft === null ? null : $this->_transactions->record($draft);
            $account->forceFill(['balance_confirmed_on' => $on])->save();

            return $valuation;
        });
    }

    /** Closing an account with money in it would make that money disappear from every total. */
    private function assertClosable(Account $account): void
    {
        if ($this->_balances->naturalCents($account) !== 0) {
            throw new \DomainException('Only what is at zero can be closed.');
        }
        if (PaySchedule::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->where('account_id', $account->id)->exists()) {
            throw new \DomainException('The account that receives the pay cannot be closed.');
        }
    }
}
