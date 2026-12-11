<?php

namespace App\Enums;

enum BenefitType: string
{
    case Aguinaldo = 'aguinaldo';
    case Ptu = 'ptu';
    case VacationPremium = 'vacation_premium';
    case SavingsFund = 'savings_fund';
}
