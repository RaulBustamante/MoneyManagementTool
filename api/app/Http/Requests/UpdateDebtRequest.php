<?php

namespace App\Http\Requests;

final class UpdateDebtRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:60'],
            'creditor' => ['sometimes', 'nullable', 'string', 'max:60'],
            'ordinary_rate' => ['sometimes', 'nullable', 'decimal:0,4', 'min:0', 'max:999'],
            'cat' => ['sometimes', 'nullable', 'decimal:0,4', 'min:0', 'max:9999'],
            'original_cents' => ['sometimes', 'nullable', ...$this->money()],
            'archived' => ['sometimes', 'boolean'],
        ];
    }
}
