<?php

namespace App\Http\Requests;

final class VoidTransactionRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return ['reason' => ['nullable', 'string', 'max:140']];
    }
}
