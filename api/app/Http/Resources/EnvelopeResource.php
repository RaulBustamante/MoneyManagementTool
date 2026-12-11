<?php

namespace App\Http\Resources;

use App\Models\Envelope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Envelope */
final class EnvelopeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ledger_id' => $this->ledger_id,
            'type' => $this->type->value,
            'name' => $this->name,
            'debt_id' => $this->debt_id,
            'currency' => $this->currency,
            'target_cents' => $this->target_cents,
            'target_on' => $this->target_on?->toDateString(),
        ];
    }
}
