<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The allocation of each pay (RN-14). Rules are never edited, a change is a new version, so a past
 * allocation can always be explained. What each cycle allocated is kept with the cycle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->date('effective_on');
            $table->json('shares'); // {destination: basis points}, adding up to 10,000
            $table->foreignId('reserve_account_id')->nullable()->constrained('accounts');
            $table->foreignId('cap_category_id')->nullable()->constrained('categories');
            $table->timestamps();
        });

        Schema::table('cycles', function (Blueprint $table) {
            $table->timestamp('allocated_at')->nullable();
            $table->json('allocation')->nullable(); // amounts and ids only, never names (D-07)
        });

        Schema::table('ledgers', function (Blueprint $table) {
            $table->unsignedSmallInteger('owner_draw_bp')->default(3000); // shares of each business sale without taxes (NEG-03)
            $table->unsignedSmallInteger('profit_bp')->default(1000);
        });
    }

    public function down(): void
    {
        Schema::table('ledgers', fn (Blueprint $table) => $table->dropColumn(['owner_draw_bp', 'profit_bp']));
        Schema::table('cycles', fn (Blueprint $table) => $table->dropColumn(['allocated_at', 'allocation']));
        Schema::dropIfExists('allocation_rules');
    }
};
