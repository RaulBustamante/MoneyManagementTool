<?php

namespace App\Http\Requests;

use App\Enums\AccountType;

final class UpdateWealthGoalRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:60'],
            'account_id' => ['sometimes', 'integer', $this->ownAccount()->whereNotIn('type', AccountType::liabilities())],
            'target_cents' => ['sometimes', ...$this->money()],
            'target_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.$this->today()->addYears(30)->toDateString()],
            'archived' => ['sometimes', 'boolean'],
        ];
    }
}
