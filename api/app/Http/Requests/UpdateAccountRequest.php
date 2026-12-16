<?php

namespace App\Http\Requests;

final class UpdateAccountRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:60'],
            'institution' => ['sometimes', 'nullable', 'string', 'max:60'],
            'for_living' => ['sometimes', 'boolean'],
            'liquid' => ['sometimes', 'boolean'],
            'deductible' => ['sometimes', 'boolean'],
            'archived' => ['sometimes', 'boolean'],
        ];
    }
}
