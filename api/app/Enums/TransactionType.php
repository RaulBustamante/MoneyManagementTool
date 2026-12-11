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
    case OpeningBalance = 'opening_balance';
    case Adjustment = 'adjustment';
}
