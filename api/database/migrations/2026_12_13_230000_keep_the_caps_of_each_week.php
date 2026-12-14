<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The caps that were in force when a deposit ended the week before. Once the new pay is given a
 * destination they can change, and "¿Respetaste tus topes?" is about the week that ended (CIE-02).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cycles', fn (Blueprint $table) => $table->json('opening_caps')->nullable()); // {category id: cents}
    }

    public function down(): void
    {
        Schema::table('cycles', fn (Blueprint $table) => $table->dropColumn('opening_caps'));
    }
};
