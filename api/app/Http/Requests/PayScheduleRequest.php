<?php

namespace App\Http\Requests;

final class PayScheduleRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'weekday' => ['required', 'integer', 'between:1,7'],
            'expected_net_cents' => ['required', ...$this->money()],
            'account_id' => ['required', $this->ownAccount()->where('currency', 'MXN')->whereIn('type', ['debit', 'cash', 'savings'])],
        ];
    }
}
