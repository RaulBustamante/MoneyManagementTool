<?php

namespace App\Http\Requests;

final class StoreClientRequest extends BusinessLedgerRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'monthly_cents' => ['nullable', ...$this->money()],
            'started_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$this->today()->addYear()->toDateString()],
        ];
    }
}
