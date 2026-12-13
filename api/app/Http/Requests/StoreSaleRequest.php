<?php

namespace App\Http\Requests;

final class StoreSaleRequest extends BusinessLedgerRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'subtotal_cents' => ['required', ...$this->money()],
            'vat_cents' => ['required', ...$this->moneyOrZero()],
            'vat_withheld_cents' => ['sometimes', ...$this->moneyOrZero()],
            'income_tax_withheld_cents' => ['sometimes', ...$this->moneyOrZero()],
            'occurred_on' => $this->pastDay(),
            'note' => ['nullable', 'string', 'max:140'],
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
