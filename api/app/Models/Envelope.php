<?php

namespace App\Models;

use App\Enums\EnvelopeType;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money set aside inside the living accounts (RN-11): it leaves the free amount.
 */
#[Fillable(['ledger_id', 'type', 'name', 'debt_id', 'currency', 'target_cents', 'target_on', 'archived_at'])]
class Envelope extends Model
{
    use BelongsToLedger, SoftDeletes;

    /** Same defaults as the columns, so a new model knows them before it is reloaded. */
    protected $attributes = ['currency' => 'MXN'];

    protected function casts(): array
    {
        return [
            'type' => EnvelopeType::class,
            'name' => 'encrypted',
            'target_cents' => 'integer',
            'target_on' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /** @return HasMany<EnvelopeEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(EnvelopeEntry::class);
    }

    /** @return BelongsTo<Debt, $this> */
    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }
}
