<?php

namespace App\Http\Requests;

/**
 * Writes that only make sense in the business ledger (sales with VAT, taxes).
 */
abstract class BusinessLedgerRequest extends LedgerFormRequest
{
    public function authorize(): bool
    {
        return ! $this->ledger()->isPersonal();
    }
}
