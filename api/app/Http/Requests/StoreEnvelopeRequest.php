<?php

namespace App\Http\Requests;

use App\Enums\EnvelopeType;
use Illuminate\Validation\Rule;

final class StoreEnvelopeRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'type' => ['sometimes', Rule::enum(EnvelopeType::class)->only([EnvelopeType::Goal, EnvelopeType::Charity, EnvelopeType::Custom])],
            'target_cents' => ['nullable', ...$this->money()],
            'target_on' => ['nullable', 'date_format:Y-m-d', 'after:'.$this->today()->toDateString()],
        ];
    }
}
