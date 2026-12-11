<?php

namespace App\Enums;

enum EnvelopeType: string
{
    case DebtExtra = 'debt_extra';
    case CardPayment = 'card_payment';
    case Goal = 'goal';
    case Charity = 'charity';
    case Custom = 'custom';
}
