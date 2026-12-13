<?php

namespace App\Http\Requests;

final class UpdateEnvelopeRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:60'],
            'target_cents' => ['sometimes', 'nullable', ...$this->money()],
            'target_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'archived' => ['sometimes', 'boolean'],
        ];
    }
}
