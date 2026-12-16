<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use Illuminate\Validation\Rule;

final class StoreAccountRequest extends LedgerFormRequest
{
    /** Cards and loans are opened as debts; the rest of the types belong to the engine. */
    private const TYPES = [AccountType::Debit, AccountType::Cash, AccountType::Savings, AccountType::Investment, AccountType::Retirement, AccountType::Housing, AccountType::Voucher];

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(AccountType::class)->only(self::TYPES)],
            'name' => ['required', 'string', 'max:60'],
            'institution' => ['nullable', 'string', 'max:60'],
            'currency' => ['sometimes', Rule::in(['MXN', 'USD'])],
            'for_living' => ['sometimes', 'boolean'],
            'liquid' => ['sometimes', 'boolean'],
            'deductible' => ['sometimes', 'boolean'],
            'balance_cents' => ['required', ...$this->balance()],
        ];
    }
}
