<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Manual rates belong to a user; official rates (phase 2, Banxico FIX) have no user.
 */
#[Fillable(['user_id', 'currency', 'rate', 'rate_on', 'source'])]
class FxRate extends Model
{
    protected function casts(): array
    {
        return [
            'rate' => 'decimal:6',
            'rate_on' => 'date',
        ];
    }
}
