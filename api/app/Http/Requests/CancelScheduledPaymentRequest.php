<?php

namespace App\Http\Requests;

final class CancelScheduledPaymentRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return ['following' => ['sometimes', 'boolean']];
    }
}
