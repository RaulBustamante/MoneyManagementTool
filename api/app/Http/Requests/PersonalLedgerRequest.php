<?php

namespace App\Http\Requests;

/**
 * Writes that only make sense in the personal ledger (pay, benefits, essential budgets).
 */
abstract class PersonalLedgerRequest extends LedgerFormRequest
{
    public function authorize(): bool
    {
        return $this->ledger()->isPersonal();
    }
}
