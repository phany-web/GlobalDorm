<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every KHQR the app issues, remembered on the server.
 *
 * Before this table, a code existed only in the payer's browser: if that tab
 * stopped asking (closed, backgrounded by the bank app, quota, a refused
 * request) the money still arrived but nothing ever booked it. Now the server
 * knows which codes are outstanding, keeps asking Bakong about them itself
 * (`bakong:reconcile`), and books what it finds - with the amount it issued,
 * never one the browser sends.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khqr_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('md5', 32)->unique();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3);
            $table->decimal('exchange_rate', 12, 4)->default(1);
            $table->decimal('amount_usd', 12, 2);
            $table->string('status', 16)->default('pending'); // pending | paid | expired
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('check_count')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_message')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('khqr_requests');
    }
};
