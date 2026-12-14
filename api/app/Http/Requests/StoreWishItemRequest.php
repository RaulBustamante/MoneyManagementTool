<?php

namespace App\Http\Requests;

final class StoreWishItemRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:80'],
            'amount_cents' => ['required', ...$this->money()],
            'category_id' => ['nullable', $this->ownCategory('expense')],
        ];
    }
}
