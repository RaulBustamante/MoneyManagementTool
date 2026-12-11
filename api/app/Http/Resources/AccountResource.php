<?php

namespace App\Http\Resources;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Account */
final class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ledger_id' => $this->ledger_id,
            'type' => $this->type->value,
            'name' => $this->name,
            'currency' => $this->currency,
            'for_living' => $this->for_living,
            'liquid' => $this->liquid,
            'institution' => $this->institution,
            'system_key' => $this->system_key?->value,
            'archived' => $this->archived_at !== null,
        ];
    }
}
