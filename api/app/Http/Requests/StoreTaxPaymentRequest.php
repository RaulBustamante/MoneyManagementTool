<?php

namespace App\Http\Requests;

final class StoreTaxPaymentRequest extends BusinessLedgerRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'vat_cents' => ['required', ...$this->moneyOrZero()],
            'income_tax_cents' => ['required', ...$this->moneyOrZero()],
            'occurred_on' => $this->pastDay(),
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
