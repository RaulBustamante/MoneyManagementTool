<?php

namespace App\Http\Requests;

final class StoreIncomeRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'category_id' => ['required', $this->ownCategory('income')],
            'amount_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'note' => ['nullable', 'string', 'max:140'],
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
