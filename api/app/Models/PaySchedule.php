<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['ledger_id', 'frequency', 'weekday', 'expected_net_cents', 'currency', 'account_id', 'category_id', 'exceptions'])]
class PaySchedule extends Model
{
    use BelongsToLedger;

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'expected_net_cents' => 'integer',
            'exceptions' => 'array',
        ];
    }
}
