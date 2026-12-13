<?php

namespace App\Http\Requests;

final class ReconcileAccountRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return [
            'balance_cents' => ['required', ...$this->balance()],
            'reason' => ['nullable', 'string', 'max:140'],
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
