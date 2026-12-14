<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Ledger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class AuditLogger
{
    /**
     * @param  array<string, scalar|null>  $changes  Non-sensitive fields only (NFR-04): never notes, names or creditors.
     */
    public function record(Model $model, string $action, array $changes = [], ?int $userId = null): void
    {
        AuditLog::create([
            'user_id' => $userId ?? (Auth::hasUser() ? Auth::id() : null),
            'ledger_id' => $model instanceof Ledger ? $model->getKey() : $model->getAttribute('ledger_id'),
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'action' => $action,
            'changes' => $changes === [] ? null : $changes,
            'created_at' => now(),
        ]);
    }
}
