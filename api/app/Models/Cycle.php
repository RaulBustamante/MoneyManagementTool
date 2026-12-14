<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pay-to-pay cycle. It starts when the pay deposit is registered (RN-09); if that deposit is voided,
 * the cycle stops being current because only cycles with a valid deposit are read. Closing it freezes
 * its figures (CIE-05). Only a closed first week, the days before any deposit, has no deposit.
 */
#[Fillable(['ledger_id', 'pay_transaction_id', 'started_on', 'iso_year', 'iso_week', 'opening_free_cents', 'opening_caps', 'closed_at', 'snapshot', 'adjustment', 'adjustment_met', 'allocated_at', 'allocation'])]
class Cycle extends Model
{
    use BelongsToLedger;

    protected static function booted(): void
    {
        static::updating(function (Cycle $cycle): void {
            if ($cycle->getOriginal('closed_at') !== null && $cycle->isDirty(['closed_at', 'snapshot', 'adjustment'])) {
                throw new \LogicException('A closed week keeps its figures (CIE-05).');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'iso_year' => 'integer',
            'iso_week' => 'integer',
            'opening_free_cents' => 'integer',
            'opening_caps' => 'array',
            'closed_at' => 'datetime',
            'snapshot' => 'array',
            'adjustment' => 'encrypted',
            'adjustment_met' => 'boolean',
            'allocated_at' => 'datetime',
            'allocation' => 'array',
        ];
    }

    /** @param Builder<Cycle> $query */
    public function scopePaid(Builder $query): void
    {
        $query->whereIn('pay_transaction_id', Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->whereNull('voided_at'));
    }

    /** @param Builder<Cycle> $query */
    public function scopeClosed(Builder $query): void
    {
        $query->whereNotNull('closed_at');
    }
}
