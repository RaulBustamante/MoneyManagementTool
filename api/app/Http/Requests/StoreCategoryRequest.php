<?php

namespace App\Http\Requests;

use App\Enums\CategoryKind;
use Illuminate\Validation\Rule;

final class StoreCategoryRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40'],
            'kind' => ['sometimes', Rule::enum(CategoryKind::class)],
            'essential' => ['sometimes', 'boolean'],
            'one_off' => ['sometimes', 'boolean'],
            'passive' => ['sometimes', 'boolean'],
            'weekly_cap_cents' => ['nullable', ...$this->money()],
            'weekly_budget_cents' => ['nullable', ...$this->moneyOrZero()],
        ];
    }
}
