<?php

namespace App\Http\Requests;

final class ReceiveBenefitRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'amount_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
