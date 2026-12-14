<?php

namespace App\Http\Requests;

use App\Enums\WishDecision;
use Illuminate\Validation\Rule;

final class DecideWishItemRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(WishDecision::class)->only([WishDecision::Discarded, WishDecision::SetAside])],
            'envelope_id' => ['required_if:decision,'.WishDecision::SetAside->value, 'nullable', $this->own('envelopes')],
        ];
    }
}
