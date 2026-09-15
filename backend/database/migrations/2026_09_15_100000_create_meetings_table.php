<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('scheduled_at');
            $table->string('location')->nullable();

            // Who is expected: everybody, only students, or only leaders.
            $table->enum('audience', ['all', 'students', 'leaders'])->default('all');

            // Check-in is only accepted while the session is open.
            $table->enum('status', ['open', 'closed'])->default('open');

            // Minutes after scheduled_at before a check-in counts as late.
            $table->unsignedInteger('late_after')->default(15);

            // The secret carried by the QR code - never expose it in listings.
            $table->string('qr_token', 64)->unique();

            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
