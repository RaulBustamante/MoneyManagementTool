<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 20);
            $table->string('name', 80);
            $table->char('base_currency', 3)->default('MXN');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'type']);
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->string('type', 20);
            $table->text('name'); // encrypted: a card or loan name often names the creditor (NFR-04)
            $table->char('currency', 3)->default('MXN');
            $table->boolean('for_living')->default(false);
            $table->boolean('liquid')->default(false);
            $table->text('institution')->nullable(); // encrypted
            $table->string('system_key', 40)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ledger_id', 'type']);
            $table->unique(['ledger_id', 'system_key']);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->string('kind', 10);
            $table->string('name', 80);
            $table->boolean('essential')->default(false);
            $table->bigInteger('weekly_cap_cents')->nullable();
            $table->string('system_key', 40)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ledger_id', 'kind']);
            $table->unique(['ledger_id', 'system_key']);
        });

        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('account_id')->unique()->constrained();
            $table->string('type', 20);
            $table->text('creditor')->nullable(); // encrypted
            $table->decimal('ordinary_rate', 7, 4)->nullable(); // annual %, without VAT
            $table->decimal('cat', 7, 4)->nullable();
            $table->boolean('payroll_deducted')->default(false);
            $table->boolean('balance_is_estimate')->default(false);
            $table->bigInteger('original_cents')->nullable();
            $table->char('currency', 3)->default('MXN');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ledger_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debts');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('ledgers');
    }
};
