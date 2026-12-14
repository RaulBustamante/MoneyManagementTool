<?php

namespace App\Http\Requests;

use App\Enums\AllocationDestination;
use Illuminate\Validation\Rule;

final class ReceiveBenefitRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', $this->ownAccount()],
            'amount_cents' => ['required', ...$this->money()],
            'occurred_on' => $this->pastDay(),
            'destination' => ['nullable', Rule::enum(AllocationDestination::class)->only([AllocationDestination::ReserveTransfer, AllocationDestination::DebtExtra, AllocationDestination::KeepFree])],
            'client_uuid' => $this->clientUuid(),
        ];
    }
}
