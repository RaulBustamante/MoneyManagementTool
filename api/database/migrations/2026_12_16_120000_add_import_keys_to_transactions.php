<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A movement that came from a bank statement remembers which line it was, so the same file never goes
 * in twice, and a keyed hash of its description, so the next statement suggests the same category
 * (IMP-01). Neither holds the description itself (D-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->char('import_key', 64)->nullable()->after('fingerprint');
            $table->char('import_label', 64)->nullable()->after('import_key');
            $table->index(['ledger_id', 'import_key']);
            $table->index(['ledger_id', 'import_label']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(['ledger_id', 'import_key']);
            $table->dropIndex(['ledger_id', 'import_label']);
            $table->dropColumn(['import_key', 'import_label']);
        });
    }
};
