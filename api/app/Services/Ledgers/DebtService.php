<?php

namespace App\Services\Ledgers;

use App\Enums\AccountType;
use App\Enums\DebtType;
use App\Enums\EnvelopeType;
use App\Models\Account;
use App\Models\Debt;
use App\Models\Envelope;
use App\Models\Ledger;
use Illuminate\Support\Facades\DB;

/**
 * Opens a debt: its liability account, its details and, for a card, its payment envelope (RN-05).
 */
final class DebtService
{
    /**
     * @param  array{creditor?: string|null, institution?: string|null, currency?: string, ordinary_rate?: string|null, cat?: string|null, payroll_deducted?: bool, balance_is_estimate?: bool, original_cents?: int|null}  $details
     */
    public function open(Ledger $ledger, DebtType $type, string $name, array $details = []): Debt
    {
        return DB::transaction(function () use ($ledger, $type, $name, $details): Debt {
            $currency = $details['currency'] ?? 'MXN';
            $account = Account::create([
                'ledger_id' => $ledger->id,
                'type' => $type === DebtType::CreditCard ? AccountType::CreditCard : AccountType::Loan,
                'name' => $name,
                'currency' => $currency,
                'institution' => $details['institution'] ?? null,
            ]);

            $debt = Debt::create([
                'ledger_id' => $ledger->id,
                'account_id' => $account->id,
                'type' => $type,
                'creditor' => $details['creditor'] ?? null,
                'ordinary_rate' => $details['ordinary_rate'] ?? null,
                'cat' => $details['cat'] ?? null,
                'payroll_deducted' => $details['payroll_deducted'] ?? false,
                'balance_is_estimate' => $details['balance_is_estimate'] ?? false,
                'original_cents' => $details['original_cents'] ?? null,
                'currency' => $currency,
            ]);

            if ($type === DebtType::CreditCard) {
                Envelope::create([
                    'ledger_id' => $ledger->id,
                    'type' => EnvelopeType::CardPayment,
                    'name' => "Pago de {$name}",
                    'debt_id' => $debt->id,
                    'currency' => $currency,
                ]);
            }

            return $debt;
        });
    }
}
