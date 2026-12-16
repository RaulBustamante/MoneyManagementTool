<?php

namespace App\Http\Requests;

final class UpdateClientRequest extends BusinessLedgerRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:60'],
            'monthly_cents' => ['sometimes', 'nullable', ...$this->money()],
            'started_on' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:'.$this->today()->addYear()->toDateString()],
            'ended_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.$this->today()->addYear()->toDateString()],
        ];
    }
}
