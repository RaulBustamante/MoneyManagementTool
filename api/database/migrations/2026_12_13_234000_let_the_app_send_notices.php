<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Notices (AVI-01 to AVI-05): which devices get them, what each person chose and what was already sent,
 * so nothing arrives twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No soft delete: the address of a device that left is of no use to anyone.
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->char('endpoint_hash', 64)->unique();
            $table->text('endpoint'); // encrypted (D-07)
            $table->text('public_key'); // encrypted
            $table->text('auth_token'); // encrypted
            $table->timestamps();
        });

        Schema::create('sent_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('notice_key', 80);
            $table->timestamp('sent_at')->nullable();
            $table->unique(['user_id', 'notice_key']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('daily_reminder')->default(true);
            $table->char('daily_reminder_at', 5)->default('18:00');
            $table->boolean('notices_by_email')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['daily_reminder', 'daily_reminder_at', 'notices_by_email']);
        });
        Schema::dropIfExists('sent_notices');
        Schema::dropIfExists('push_subscriptions');
    }
};
