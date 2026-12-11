<?php

namespace App\Http\Resources;

use App\Models\ScheduledPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ScheduledPayment */
final class ScheduledPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ledger_id' => $this->ledger_id,
            'debt_id' => $this->debt_id,
            'name' => $this->name,
            'due_on' => $this->due_on->toDateString(),
            'amount_cents' => $this->amount_cents,
            'paid_cents' => $this->paid_cents,
            'currency' => $this->currency,
            'essential' => $this->essential,
            'payroll_deducted' => $this->payroll_deducted,
            'status' => $this->status->value,
        ];
    }
}
