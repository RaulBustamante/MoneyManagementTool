<?php

namespace App\Enums;

/**
 * Categories the engine posts to on its own (RN-06, RN-07, RN-10, RN-21, NEG-01).
 */
enum SystemCategory: string
{
    case Salary = 'salary';
    case OwnerDrawIncome = 'owner_draw_income';
    case Sales = 'sales';
    case Interest = 'interest';
    case InterestVat = 'interest_vat';
    case Fees = 'fees';
    case Insurance = 'insurance';
    case FxDifference = 'fx_difference';
    case MarketValue = 'market_value';
    case Benefits = 'benefits';
    case Adjustments = 'adjustments';
    case IncomeTax = 'income_tax';

    public function kind(): CategoryKind
    {
        return match ($this) {
            self::Salary, self::OwnerDrawIncome, self::Sales, self::FxDifference, self::MarketValue, self::Benefits => CategoryKind::Income,
            default => CategoryKind::Expense,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Salary => 'Sueldo',
            self::OwnerDrawIncome => 'Retiro de mi negocio',
            self::Sales => 'Ventas',
            self::Interest => 'Intereses',
            self::InterestVat => 'IVA de intereses',
            self::Fees => 'Comisiones',
            self::Insurance => 'Seguros',
            self::FxDifference => 'Diferencia cambiaria',
            self::MarketValue => 'Cambio de valor de inversiones',
            self::Benefits => 'Prestaciones',
            self::Adjustments => 'Ajustes',
            self::IncomeTax => 'ISR',
        };
    }
}
