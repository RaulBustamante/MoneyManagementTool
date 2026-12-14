<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * "Lo pienso 24 horas" (ALC-02, ALC-03): what someone wanted to buy, when the pause ends and what was
 * decided in the end.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wish_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->text('description'); // encrypted (D-07)
            $table->bigInteger('amount_cents');
            $table->char('currency', 3)->default('MXN');
            $table->foreignId('category_id')->nullable()->constrained();
            $table->timestamp('decide_after')->nullable();
            $table->string('decision', 20)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ledger_id', 'decided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wish_items');
    }
};
