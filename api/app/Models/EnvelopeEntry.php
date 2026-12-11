<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An entry counts while its transaction (if any) is not voided and the entry itself is not voided.
 */
#[Fillable(['ledger_id', 'envelope_id', 'transaction_id', 'amount_cents', 'entry_on', 'reason', 'consumes_through'])]
class EnvelopeEntry extends Model
{
    use BelongsToLedger;

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'entry_on' => 'date',
            'consumes_through' => 'date',
            'voided_at' => 'datetime',
            'void_reason' => 'encrypted',
        ];
    }

    /**
     * @param  Builder<EnvelopeEntry>  $query
     */
    public function scopeCounting(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('voided_at'))
            ->where(function (Builder $q): void {
                $q->whereNull($this->qualifyColumn('transaction_id'))
                    ->orWhereIn($this->qualifyColumn('transaction_id'), Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->whereNull('voided_at'));
            });
    }
}
