<?php

namespace App\Http\Requests;

final class UpdateCategoryRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:40'],
            'essential' => ['sometimes', 'boolean'],
            'one_off' => ['sometimes', 'boolean'],
            'passive' => ['sometimes', 'boolean'],
            'weekly_cap_cents' => ['sometimes', 'nullable', ...$this->money()],
            'weekly_budget_cents' => ['sometimes', 'nullable', ...$this->moneyOrZero()],
            'archived' => ['sometimes', 'boolean'],
        ];
    }
}
