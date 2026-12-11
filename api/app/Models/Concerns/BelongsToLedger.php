<?php

namespace App\Models\Concerns;

use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToLedger
{
    public static function bootBelongsToLedger(): void
    {
        static::addGlobalScope(new OwnedByAuthenticatedUser);
    }

    /** @return BelongsTo<Ledger, $this> */
    public function ledger(): BelongsTo
    {
        return $this->belongsTo(Ledger::class);
    }

    public function ownerId(): ?int
    {
        return Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->whereKey($this->getAttribute('ledger_id'))->value('user_id');
    }
}
