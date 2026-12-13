<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

final class TransactionIndexRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', Rule::in(['all', 'unplanned', 'voided'])],
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
