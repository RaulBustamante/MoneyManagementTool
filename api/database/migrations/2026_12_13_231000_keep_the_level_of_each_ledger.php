<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The level is worked out from the data, but one that was reached does not go down (RN-15), so the
 * highest one is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->unsignedTinyInteger('level')->default(1);
            $table->date('level_reached_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ledgers', fn (Blueprint $table) => $table->dropColumn(['level', 'level_reached_on']));
    }
};
