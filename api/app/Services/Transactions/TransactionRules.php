<?php

namespace App\Services\Transactions;

use App\Enums\AccountNature;
use App\Models\Account;
use App\Models\ScheduledPayment;

/**
 * What every draft must respect, whoever composes it.
 */
final class TransactionRules
{
    public static function positive(int $cents): void
    {
        if ($cents <= 0) {
            throw new InvalidTransaction('Amounts are positive; the direction comes from the operation.');
        }
    }

    public static function asset(Account $account): void
    {
        if ($account->type->nature() !== AccountNature::Asset) {
            throw new InvalidTransaction('This operation needs an asset account (cash, debit, savings).');
        }
    }

    /**
     * A commitment paid by this transaction: it must belong to the debt being paid (or to no debt
     * for a plain expense), and only card payments settle card statements.
     */
    public static function commitment(ScheduledPayment $payment, ?int $debtId, bool $statement = false): ScheduledPayment
    {
        if ($payment->debt_id !== $debtId || ($payment->card_statement_id !== null) !== $statement || $payment->superseded_by_statement_id !== null) {
            throw new InvalidTransaction('That commitment does not belong to what is being paid.');
        }

        return $payment;
    }
}
