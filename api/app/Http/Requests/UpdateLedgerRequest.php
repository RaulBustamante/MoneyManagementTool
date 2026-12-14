<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

final class UpdateLedgerRequest extends LedgerFormRequest
{
    public const SETUP_STEPS = 5;

    public function rules(): array
    {
        return [
            'setup_step' => ['sometimes', 'integer', 'between:1,'.self::SETUP_STEPS],
            'setup_completed' => ['sometimes', 'accepted'],
            'income_tax_bp' => ['sometimes', 'integer', 'between:0,3500'],
            'owner_draw_bp' => ['required_with:profit_bp', 'integer', 'between:0,10000'],
            'profit_bp' => ['required_with:owner_draw_bp', 'integer', 'between:0,10000'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->integer('owner_draw_bp') + $this->integer('profit_bp') > 10000) {
                    $validator->errors()->add('owner_draw_bp', 'Tu retiro y la utilidad no pueden pasar de 100.');
                }
            },
        ];
    }
}
