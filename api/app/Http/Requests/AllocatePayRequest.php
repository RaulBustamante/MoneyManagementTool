<?php

namespace App\Http\Requests;

final class AllocatePayRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'rest_cents' => ['required', ...$this->money()],
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
