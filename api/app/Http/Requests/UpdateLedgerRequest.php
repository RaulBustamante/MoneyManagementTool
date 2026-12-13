<?php

namespace App\Http\Requests;

final class UpdateLedgerRequest extends LedgerFormRequest
{
    public const SETUP_STEPS = 5;

    public function rules(): array
    {
        return [
            'setup_step' => ['sometimes', 'integer', 'between:1,'.self::SETUP_STEPS],
            'setup_completed' => ['sometimes', 'accepted'],
            'income_tax_bp' => ['sometimes', 'integer', 'between:0,3500'],
        ];
    }
}
