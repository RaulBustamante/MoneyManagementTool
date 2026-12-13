<?php

namespace App\Http\Requests;

use App\Support\UserClock;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreFxRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rate belongs to whoever sends it
    }

    public function rules(): array
    {
        return [
            'currency' => ['required', Rule::in(['USD'])],
            'rate' => ['required', 'decimal:0,6', 'gt:0', 'lt:1000'],
        ];
    }

    public function day(): string
    {
        return UserClock::today($this->user())->toDateString();
    }
}
