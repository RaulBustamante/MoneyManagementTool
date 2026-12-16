<?php

namespace App\Http\Requests;

use App\Enums\AccountType;

final class StoreWealthGoalRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'account_id' => ['required', 'integer', $this->ownAccount()->whereNotIn('type', AccountType::liabilities())],
            'target_cents' => ['required', ...$this->money()],
            'target_on' => ['nullable', 'date_format:Y-m-d', 'after:'.$this->today()->toDateString(), 'before_or_equal:'.$this->today()->addYears(30)->toDateString()],
        ];
    }
}
