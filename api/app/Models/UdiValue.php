<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The value of the UDI on a day, as the Diario Oficial publishes it. It is public and the same for
 * everybody, so it has no owner and nothing to undo: no soft deletes.
 */
#[Fillable(['value_on', 'value'])]
class UdiValue extends Model
{
    protected function casts(): array
    {
        return [
            'value_on' => 'date',
            'value' => 'decimal:6',
        ];
    }
}
