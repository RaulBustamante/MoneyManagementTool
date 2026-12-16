<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A client of the business and, when it has one, its subscription without VAT (NEG-04).
 */
#[Fillable(['ledger_id', 'name', 'monthly_cents', 'started_on', 'ended_on'])]
class Client extends Model
{
    use BelongsToLedger, SoftDeletes;

    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'monthly_cents' => 'integer',
            'started_on' => 'date',
            'ended_on' => 'date',
        ];
    }

    /** Paying on that day: it had started and had not ended. */
    public function isActiveOn(string $day): bool
    {
        return $this->started_on->toDateString() <= $day && ($this->ended_on === null || $this->ended_on->toDateString() > $day);
    }
}
