<?php

namespace App\Http\Requests;

use App\Enums\BenefitType;
use Illuminate\Validation\Rule;

final class StoreBenefitRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(BenefitType::class)],
            'expected_cents' => ['required', ...$this->money()],
            'expected_on' => ['required', ...$this->dueDay()],
        ];
    }
}
