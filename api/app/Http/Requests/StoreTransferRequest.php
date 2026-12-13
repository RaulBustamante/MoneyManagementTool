<?php

namespace App\Http\Requests;

final class StoreTransferRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'from_account_id' => ['required', $this->ownAccount()],
            'to_account_id' => ['required', 'different:from_account_id', $this->ownAccount()],
            'amount_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
