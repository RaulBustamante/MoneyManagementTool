<?php

namespace App\Enums;

enum DebtType: string
{
    case CreditCard = 'credit_card';
    case Loan = 'loan';
    case Other = 'other';
}
