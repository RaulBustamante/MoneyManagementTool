<?php

namespace App\Enums;

/**
 * Kinds of debt people recognize (COM-01). The engine only tells cards apart from everything else.
 */
enum DebtType: string
{
    case CreditCard = 'credit_card';
    case Loan = 'loan';
    case Payroll = 'payroll';
    case SavingsBank = 'savings_bank';
    case Fintech = 'fintech';
    case VendorPlan = 'vendor_plan';
    case Family = 'family';
    case Other = 'other';
}
