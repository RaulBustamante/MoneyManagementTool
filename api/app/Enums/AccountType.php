<?php

namespace App\Enums;

enum AccountType: string
{
    case Debit = 'debit';
    case Cash = 'cash';
    case Savings = 'savings';
    case Investment = 'investment';
    case Retirement = 'retirement';
    case Housing = 'housing';
    case Voucher = 'voucher';
    case Receivable = 'receivable';
    case CreditCard = 'credit_card';
    case Loan = 'loan';
    case Payable = 'payable';
    case Equity = 'equity';

    public function nature(): AccountNature
    {
        return match ($this) {
            self::CreditCard, self::Loan, self::Payable => AccountNature::Liability,
            self::Equity => AccountNature::Equity,
            default => AccountNature::Asset,
        };
    }

    /** @return list<string> the types that hold money or things of one's own */
    public static function assets(): array
    {
        return array_values(array_column(array_filter(self::cases(), fn (self $type): bool => $type->nature() === AccountNature::Asset), 'value'));
    }

    /** @return list<string> the types that are owed */
    public static function liabilities(): array
    {
        return array_values(array_column(array_filter(self::cases(), fn (self $type): bool => $type->isLiability()), 'value'));
    }

    /** Long-term assets: worth something, but not money to live on nor a reserve (INV-01, INV-02). */
    public function isLongTerm(): bool
    {
        return in_array($this, [self::Investment, self::Retirement, self::Housing], true);
    }

    public function isLiability(): bool
    {
        return $this->nature() === AccountNature::Liability;
    }
}
