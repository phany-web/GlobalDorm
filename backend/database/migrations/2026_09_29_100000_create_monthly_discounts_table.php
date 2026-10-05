<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_discounts', function (Blueprint $table) {
            $table->id();
            // student | room
            $table->string('target', 20);
            // Whichever of the two the target is: the student, or the room.
            $table->unsignedBigInteger('student_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            // amount | percent - the same two the student's own discount uses.
            $table->string('discount_type', 20);
            $table->decimal('discount_value', 10, 2);
            $table->string('discount_note', 255)->nullable();
            $table->string('month', 20);
            $table->year('year');
            // Who gave it, so the office can be asked about it later.
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            // One discount per student per month, one per room per month.
            $table->unique(['student_id', 'month', 'year']);
            $table->unique(['room_id', 'month', 'year']);
            $table->index(['month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_discounts');
    }
};
