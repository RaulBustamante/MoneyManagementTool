<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What the first delivery (Orden) needs on top of the engine: the resumable "Foto de hoy", recurring
 * commitments, the payment someone plans for a card, and the income tax estimate of the business.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->unsignedTinyInteger('setup_step')->default(0);
            $table->timestamp('setup_completed_at')->nullable();
            $table->unsignedSmallInteger('income_tax_bp')->default(100); // estimate over collected income, in basis points
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->date('balance_confirmed_on')->nullable(); // last time the owner checked it against the bank (MOT-04)
        });

        Schema::table('card_statements', function (Blueprint $table) {
            $table->bigInteger('planned_payment_cents')->nullable(); // NULL: pay enough to generate no interest
        });

        Schema::table('installment_plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('prior_count')->default(0); // installments billed before the app knew the card
        });

        Schema::table('scheduled_payments', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained();
            $table->char('series_uuid', 36)->nullable();
            $table->date('series_anchor_on')->nullable(); // dates are computed from the anchor, so the 31st never drifts
            $table->unsignedSmallInteger('sequence')->nullable();
            $table->unsignedSmallInteger('sequence_total')->nullable();
            $table->unique(['series_uuid', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::table('scheduled_payments', function (Blueprint $table) {
            $table->dropUnique(['series_uuid', 'sequence']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['series_uuid', 'series_anchor_on', 'sequence', 'sequence_total']);
        });
        Schema::table('installment_plans', fn (Blueprint $table) => $table->dropColumn('prior_count'));
        Schema::table('card_statements', fn (Blueprint $table) => $table->dropColumn('planned_payment_cents'));
        Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn('balance_confirmed_on'));
        Schema::table('ledgers', fn (Blueprint $table) => $table->dropColumn(['setup_step', 'setup_completed_at', 'income_tax_bp']));
    }
};
