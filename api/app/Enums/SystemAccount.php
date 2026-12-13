<?php

namespace App\Enums;

/**
 * Accounts every ledger gets at provisioning time (RN-21, NEG-01).
 */
enum SystemAccount: string
{
    case OpeningEquity = 'opening_equity';
    case OwnerContributions = 'owner_contributions';
    case OwnerDraws = 'owner_draws';
    case BusinessInvestment = 'business_investment';
    case VatPayable = 'vat_payable';
    case IncomeTaxWithheld = 'income_tax_withheld';

    public function type(): AccountType
    {
        return match ($this) {
            self::BusinessInvestment => AccountType::Investment,
            self::VatPayable => AccountType::Payable,
            self::IncomeTaxWithheld => AccountType::Receivable,
            default => AccountType::Equity,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::OpeningEquity => 'Patrimonio inicial',
            self::OwnerContributions => 'Aportaciones del dueño',
            self::OwnerDraws => 'Retiros del dueño',
            self::BusinessInvestment => 'Inversión en mi negocio',
            self::VatPayable => 'IVA por pagar',
            self::IncomeTaxWithheld => 'ISR retenido por acreditar',
        };
    }
}
