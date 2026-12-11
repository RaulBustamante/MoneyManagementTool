<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Double entry in integer cents (D-04). Transactions and postings have no soft deletes:
 * a transaction is voided with voided_at and stops counting everywhere (D-21, RN-18).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->date('occurred_on');
            $table->string('type', 30);
            $table->boolean('planned')->nullable();
            $table->unsignedTinyInteger('installment_months')->nullable();
            $table->text('note')->nullable(); // encrypted
            $table->char('transfer_group_id', 36)->nullable()->index();
            $table->char('client_uuid', 36);
            $table->char('fingerprint', 64)->nullable(); // a replay with the same client_uuid must carry the same content
            $table->foreignId('replaces_transaction_id')->nullable()->constrained('transactions');
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable(); // encrypted
            $table->timestamps();
            $table->unique(['ledger_id', 'client_uuid']);
            $table->index(['ledger_id', 'occurred_on']);
        });

        Schema::create('postings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('transaction_id')->constrained();
            $table->foreignId('account_id')->nullable()->constrained();
            $table->foreignId('category_id')->nullable()->constrained();
            $table->bigInteger('amount_cents'); // signed, in the posting currency
            $table->char('currency', 3)->default('MXN');
            $table->decimal('fx_rate', 18, 6)->default(1);
            $table->date('fx_date')->nullable();
            $table->string('fx_source', 20)->nullable();
            $table->bigInteger('amount_mxn_cents');
        });

        // Exactly one target per posting. MySQL forbids referential actions on these columns, so the FKs stay RESTRICT.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE postings ADD CONSTRAINT chk_postings_target CHECK ((account_id IS NULL) <> (category_id IS NULL))');
        }

        Schema::create('card_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('debt_id')->constrained();
            $table->date('cut_on');
            $table->date('due_on');
            $table->bigInteger('statement_balance_cents');
            $table->bigInteger('minimum_payment_cents')->nullable();
            $table->bigInteger('no_interest_payment_cents');
            $table->bigInteger('interest_cents')->default(0);
            $table->bigInteger('interest_vat_cents')->default(0);
            $table->bigInteger('fees_cents')->default(0);
            $table->bigInteger('credit_limit_cents')->nullable();
            $table->char('currency', 3)->default('MXN');
            $table->foreignId('charges_transaction_id')->nullable()->constrained('transactions');
            $table->timestamps();
            $table->unique(['debt_id', 'cut_on']);
        });

        Schema::create('installment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('debt_id')->constrained();
            $table->foreignId('purchase_transaction_id')->constrained('transactions');
            $table->text('description')->nullable(); // encrypted
            $table->bigInteger('total_cents');
            $table->bigInteger('monthly_cents');
            $table->unsignedTinyInteger('months');
            $table->unsignedTinyInteger('billed_count')->default(0);
            $table->char('currency', 3)->default('MXN');
            $table->timestamps();
        });

        Schema::create('scheduled_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('debt_id')->nullable()->constrained();
            $table->foreignId('card_statement_id')->nullable()->constrained();
            $table->text('name')->nullable(); // encrypted; NULL when it comes from the debt's creditor
            $table->date('due_on');
            $table->bigInteger('amount_cents');
            $table->char('currency', 3)->default('MXN');
            $table->boolean('essential')->default(false);
            $table->boolean('payroll_deducted')->default(false);
            $table->string('status', 10)->default('pending'); // derived from payment links (RN-19)
            $table->bigInteger('paid_cents')->default(0);     // derived from payment links (RN-19)
            $table->string('recurrence', 40)->nullable();
            // A newer statement already includes what an older one left unpaid (RN-01).
            $table->foreignId('superseded_by_statement_id')->nullable()->constrained('card_statements');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['ledger_id', 'status', 'due_on']);
        });

        Schema::create('payment_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('scheduled_payment_id')->constrained();
            $table->foreignId('transaction_id')->constrained();
            $table->bigInteger('amount_cents');
            $table->timestamps();
        });

        Schema::create('envelopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->string('type', 20);
            $table->text('name'); // encrypted (NFR-04)
            $table->foreignId('debt_id')->nullable()->constrained();
            $table->char('currency', 3)->default('MXN');
            $table->bigInteger('target_cents')->nullable();
            $table->date('target_on')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['ledger_id', 'debt_id']);
        });

        Schema::create('envelope_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained();
            $table->foreignId('envelope_id')->constrained();
            $table->foreignId('transaction_id')->nullable()->constrained();
            $table->bigInteger('amount_cents'); // signed, in the envelope currency
            $table->date('entry_on');
            $table->string('reason', 30);
            $table->date('consumes_through')->nullable(); // a card payment only consumes purchases up to its statement cut
            $table->timestamp('voided_at')->nullable();      // only for entries without a transaction
            $table->text('void_reason')->nullable();         // encrypted
            $table->timestamps();
            $table->index(['envelope_id', 'entry_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envelope_entries');
        Schema::dropIfExists('envelopes');
        Schema::dropIfExists('payment_links');
        Schema::dropIfExists('scheduled_payments');
        Schema::dropIfExists('installment_plans');
        Schema::dropIfExists('card_statements');
        Schema::dropIfExists('postings');
        Schema::dropIfExists('transactions');
    }
};
