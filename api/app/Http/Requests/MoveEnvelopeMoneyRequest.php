<?php

namespace App\Http\Requests;

final class MoveEnvelopeMoneyRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return ['amount_cents' => ['required', ...$this->money()]];
    }
}
