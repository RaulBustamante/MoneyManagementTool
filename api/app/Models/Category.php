<?php

namespace App\Models;

use App\Enums\CategoryKind;
use App\Enums\SystemCategory;
use App\Models\Concerns\BelongsToLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['ledger_id', 'kind', 'name', 'essential', 'one_off', 'passive', 'weekly_cap_cents', 'system_key', 'archived_at'])]
class Category extends Model
{
    use BelongsToLedger, SoftDeletes;

    protected function casts(): array
    {
        return [
            'kind' => CategoryKind::class,
            'system_key' => SystemCategory::class,
            'essential' => 'boolean',
            'one_off' => 'boolean',
            'passive' => 'boolean',
            'weekly_cap_cents' => 'integer',
            'archived_at' => 'datetime',
        ];
    }
}
