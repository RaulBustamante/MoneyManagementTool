<?php

namespace App\Http\Requests;

final class RevalueAccountRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'value_cents' => ['required', ...$this->moneyOrZero()],
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
