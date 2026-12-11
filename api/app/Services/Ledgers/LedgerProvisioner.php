<?php

namespace App\Services\Ledgers;

use App\Enums\LedgerType;
use App\Enums\SystemAccount;
use App\Enums\SystemCategory;
use App\Models\Account;
use App\Models\Category;
use App\Models\Ledger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Every user gets a personal ledger and a business ledger (LIB-01), each with its equity accounts (RN-21)
 * and the categories the engine posts to on its own.
 */
final class LedgerProvisioner
{
    private const COMMON_ACCOUNTS = [SystemAccount::OpeningEquity, SystemAccount::OwnerContributions, SystemAccount::OwnerDraws];

    private const COMMON_CATEGORIES = [SystemCategory::Interest, SystemCategory::InterestVat, SystemCategory::Fees, SystemCategory::Insurance, SystemCategory::FxDifference];

    /**
     * @return array{personal: Ledger, business: Ledger}
     */
    public function provision(User $user): array
    {
        return DB::transaction(function () use ($user): array {
            $personal = $this->ledger($user, LedgerType::Personal, 'Personal');
            $business = $this->ledger($user, LedgerType::Business, (string) config('brand.business_ledger_name'));

            foreach ([$personal, $business] as $ledger) {
                foreach (self::COMMON_ACCOUNTS as $key) {
                    $this->account($ledger, $key);
                }
                foreach (self::COMMON_CATEGORIES as $key) {
                    $this->category($ledger, $key);
                }
            }

            $this->account($personal, SystemAccount::BusinessInvestment);
            $this->category($personal, SystemCategory::Salary);
            $this->category($personal, SystemCategory::OwnerDrawIncome);
            $this->account($business, SystemAccount::VatPayable);
            $this->category($business, SystemCategory::Sales);

            return ['personal' => $personal, 'business' => $business];
        });
    }

    private function ledger(User $user, LedgerType $type, string $name): Ledger
    {
        return Ledger::create(['user_id' => $user->id, 'type' => $type, 'name' => $name, 'base_currency' => 'MXN']);
    }

    private function account(Ledger $ledger, SystemAccount $key): void
    {
        Account::create([
            'ledger_id' => $ledger->id,
            'type' => $key->type(),
            'name' => $key->label(),
            'currency' => 'MXN',
            'system_key' => $key,
        ]);
    }

    private function category(Ledger $ledger, SystemCategory $key): void
    {
        Category::create([
            'ledger_id' => $ledger->id,
            'kind' => $key->kind(),
            'name' => $key->label(),
            'system_key' => $key,
        ]);
    }
}
