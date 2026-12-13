<?php

namespace App\Http\Requests;

final class UpdateScheduledPaymentRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:60'],
            'amount_cents' => ['sometimes', ...$this->money()],
            'due_on' => ['sometimes', ...$this->dueDay()],
            'category_id' => ['sometimes', 'nullable', $this->ownCategory('expense')],
            'essential' => ['sometimes', 'boolean'],
            'following' => ['sometimes', 'boolean'],
        ];
    }
}
