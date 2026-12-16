<?php

namespace App\Enums;

enum TransactionType: string
{
    case Expense = 'expense';
    case Income = 'income';
    case Transfer = 'transfer';
    case DebtPayment = 'debt_payment';
    case LoanDisbursement = 'loan_disbursement';
    case OwnerDraw = 'owner_draw';
    case CapitalContribution = 'capital_contribution';
    case CardCharges = 'card_charges';
    case FxRevaluation = 'fx_revaluation';
    case Valuation = 'valuation';
    case OpeningBalance = 'opening_balance';
    case Adjustment = 'adjustment';

    /**
     * What a person can undo by hand. Card charges change with their statement, the opening balance is
     * fixed by reconciling the account, and a revaluation is replaced by the next rate.
     */
    public function isVoidable(): bool
    {
        return ! in_array($this, [self::CardCharges, self::FxRevaluation, self::OpeningBalance], true);
    }
}
