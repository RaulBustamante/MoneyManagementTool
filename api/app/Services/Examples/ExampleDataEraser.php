<?php

namespace App\Services\Examples;

use App\Models\Ledger;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Ledgers\LedgerProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Takes the example back: everything in both ledgers goes, and the person gets two new empty ones to
 * start their own Foto de hoy. It only works while the account is marked as example data, so nothing
 * real can be erased this way. The account itself, its password and its devices stay.
 */
final class ExampleDataEraser
{
    public function __construct(
        private readonly LedgerProvisioner $_provisioner,
        private readonly AuditLogger $_audit,
    ) {}

    public function erase(User $user): void
    {
        if ($user->example_data_at === null) {
            throw new \DomainException('Only example data is erased this way.');
        }

        DB::transaction(function () use ($user): void {
            $ids = Ledger::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->withTrashed()->where('user_id', $user->id)->pluck('id')->all();
            // Rows point at each other (a payment at its purchase, a statement at the next one): they all go together.
            Schema::withoutForeignKeyConstraints(function () use ($ids): void {
                foreach ($this->tablesWithLedgers() as $table) {
                    DB::table($table)->whereIn('ledger_id', $ids)->delete();
                }
                DB::table('ledgers')->whereIn('id', $ids)->delete();
            });
            DB::table('sent_notices')->where('user_id', $user->id)->delete();

            $user->forceFill(['example_data_at' => null])->save();
            ['personal' => $personal] = $this->_provisioner->provision($user);
            $this->_audit->record($personal, 'example_data_erased', userId: $user->id);
        });
    }

    /** @return list<string> */
    private function tablesWithLedgers(): array
    {
        return array_values(array_filter(
            Schema::getTableListing(schemaQualified: false),
            fn (string $table): bool => $table !== 'ledgers' && Schema::hasColumn($table, 'ledger_id'),
        ));
    }
}
