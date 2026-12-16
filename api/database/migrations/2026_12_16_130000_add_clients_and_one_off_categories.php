<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The business's clients and what each one pays a month (NEG-04), and the expense categories that are
 * a one-off investment, shown apart from running the business (NEG-05).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->text('name'); // encrypted (D-07)
            $table->bigInteger('monthly_cents')->nullable(); // without VAT; null for a client without a subscription
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ledger_id', 'ended_on']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->boolean('one_off')->default(false)->after('essential');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn('one_off');
        });
        Schema::dropIfExists('clients');
    }
};
