<?php

namespace App\Http\Requests;

final class CloseWeekRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'], // first day of the week on screen, so no other one is closed
            'adjustment' => ['nullable', 'string', 'max:140'],
            'previous_met' => ['nullable', 'boolean'],
        ];
    }
}
