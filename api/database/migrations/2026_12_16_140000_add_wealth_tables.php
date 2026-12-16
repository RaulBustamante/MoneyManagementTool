<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 · Patrimonio: retirement contributions that are deductible (INV-07), passive income by source
 * (INV-06), debts that passed the four conditions (INV-04), wealth goals (INV-03) and the value of the
 * UDI of each day, to tell what an investment earned after inflation (INV-01).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->boolean('deductible')->default(false)->after('liquid');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->boolean('passive')->default(false)->after('one_off');
        });

        Schema::table('debts', function (Blueprint $table): void {
            $table->boolean('productive')->default(false)->after('balance_is_estimate');
            $table->date('productive_checked_on')->nullable()->after('productive');
        });

        Schema::create('wealth_goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('account_id')->constrained(); // where the money for it is kept
            $table->text('name'); // encrypted (D-07)
            $table->bigInteger('target_cents');
            $table->date('target_on')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ledger_id', 'archived_at']);
        });

        // Public data that is the same for everybody, like the official rates: no user, no ledger.
        Schema::create('udi_values', function (Blueprint $table): void {
            $table->id();
            $table->date('value_on')->unique();
            $table->decimal('value', 12, 6);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('udi_values');
        Schema::dropIfExists('wealth_goals');
        Schema::table('debts', function (Blueprint $table): void {
            $table->dropColumn(['productive', 'productive_checked_on']);
        });
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn('passive');
        });
        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropColumn('deductible');
        });
    }
};
