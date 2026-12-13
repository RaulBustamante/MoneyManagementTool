<?php

namespace App\Http\Requests;

final class MovePaydayRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->today()->subWeek()->toDateString()],
        ];
    }
}
