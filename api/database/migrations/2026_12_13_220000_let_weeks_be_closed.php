<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The weekly close (CIE-01, CIE-05). The days before the first registered deposit are a week too, so a
 * cycle can exist without a deposit, and each deposit keeps what was still free when it arrived.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cycles', function (Blueprint $table) {
            $table->foreignId('pay_transaction_id')->nullable()->change(); // NULL: the days before the first deposit
        });
        Schema::table('cycles', function (Blueprint $table) {
            $table->bigInteger('opening_free_cents')->nullable(); // "te sobró" of the cycle before; NULL if a rate was missing
        });
    }

    public function down(): void
    {
        Schema::table('cycles', fn (Blueprint $table) => $table->dropColumn('opening_free_cents'));
        // Fails if a first week was closed, instead of throwing that week away.
        Schema::table('cycles', fn (Blueprint $table) => $table->foreignId('pay_transaction_id')->nullable(false)->change());
    }
};
