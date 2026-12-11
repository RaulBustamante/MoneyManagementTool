<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('essential_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('category_id')->unique()->constrained();
            $table->bigInteger('weekly_cents');
            $table->char('currency', 3)->default('MXN');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pay_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->unique()->constrained();
            $table->string('frequency', 10)->default('weekly');
            $table->unsignedTinyInteger('weekday'); // ISO-8601: 1 = Monday ... 7 = Sunday
            $table->bigInteger('expected_net_cents');
            $table->char('currency', 3)->default('MXN');
            $table->foreignId('account_id')->constrained();
            $table->foreignId('category_id')->constrained();
            $table->json('exceptions')->nullable(); // {"original Y-m-d": "moved Y-m-d"}
            $table->timestamps();
        });

        Schema::create('cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('pay_transaction_id')->constrained('transactions');
            $table->date('started_on');
            $table->unsignedSmallInteger('iso_year')->nullable();
            $table->unsignedTinyInteger('iso_week')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->text('adjustment')->nullable();
            $table->boolean('adjustment_met')->nullable();
            $table->timestamps();
            $table->index(['ledger_id', 'started_on']);
        });

        Schema::create('benefits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->string('type', 20);
            $table->bigInteger('expected_cents');
            $table->char('currency', 3)->default('MXN');
            $table->date('expected_on');
            $table->foreignId('received_transaction_id')->nullable()->constrained('transactions');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('fx_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained(); // NULL for official rates shared by everyone
            $table->char('currency', 3);
            $table->decimal('rate', 18, 6);
            $table->date('rate_on');
            $table->string('source', 20);
            $table->timestamps();
            $table->unique(['user_id', 'currency', 'rate_on', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fx_rates');
        Schema::dropIfExists('benefits');
        Schema::dropIfExists('cycles');
        Schema::dropIfExists('pay_schedules');
        Schema::dropIfExists('essential_budgets');
    }
};
