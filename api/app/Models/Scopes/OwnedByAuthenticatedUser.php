<?php

namespace App\Models\Scopes;

use App\Models\Ledger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Defense in depth for multi-user isolation (D-05, NFR-05): inside a request with a signed-in user,
 * ledger-owned rows from other users simply do not exist. Policies still authorize every access.
 * Console commands and services without a signed-in user work on explicit ledgers.
 */
final class OwnedByAuthenticatedUser implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $userId = Auth::hasUser() ? Auth::id() : null;
        if ($userId === null) {
            return;
        }

        if ($model instanceof Ledger) {
            $builder->where($model->qualifyColumn('user_id'), $userId);

            return;
        }

        $builder->whereIn(
            $model->qualifyColumn('ledger_id'),
            Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->select('id')->where('user_id', $userId)
        );
    }
}
