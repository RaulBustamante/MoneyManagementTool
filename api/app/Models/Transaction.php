<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * No soft deletes on purpose: a transaction is voided with voided_at and stops counting everywhere (D-21, RN-18).
 */
#[Fillable(['ledger_id', 'occurred_on', 'type', 'planned', 'installment_months', 'note', 'transfer_group_id', 'client_uuid', 'fingerprint', 'replaces_transaction_id'])]
class Transaction extends Model
{
    use BelongsToLedger;

    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
            'type' => TransactionType::class,
            'planned' => 'boolean',
            'installment_months' => 'integer',
            'note' => 'encrypted',
            'voided_at' => 'datetime',
            'void_reason' => 'encrypted',
        ];
    }

    /** @return HasMany<Posting, $this> */
    public function postings(): HasMany
    {
        return $this->hasMany(Posting::class);
    }

    /** @return HasMany<EnvelopeEntry, $this> */
    public function envelopeEntries(): HasMany
    {
        return $this->hasMany(EnvelopeEntry::class);
    }

    /** @param Builder<Transaction> $query */
    public function scopeValid(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('voided_at'));
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }
}
