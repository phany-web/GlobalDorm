<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The discounts that are only good for one month.
 *
 * One table carries both of them, because they are the same thing pointed at
 * different people:
 *
 *   target = student - the "Individual discount (current month only)": one
 *                      person, for the rent, water, electricity and the other
 *                      fees of that one month.
 *   target = room    - the "Room-wide discount (current month only)": the whole
 *                      room, on the same lines, for the same one month.
 *
 * Neither of them ever reaches the arrears or the late fees. The student's
 * comprehensive discount - "all costs, arrears included" - stays on the student
 * (students.discount_*), because it has to follow them into every month.
 *
 * A month is spelled out by name (January...) and year, the way the bills spell
 * it, so the row lines up with the invoice it belongs to. The unique indexes
 * stop a second discount being saved for the same person or room in the same
 * month, and a row is deleted when the discount is taken away.
 *
 * The dorm's tables are MyISAM, so the holder columns are plain indexed ids
 * rather than foreign keys - a foreign key cannot reference a MyISAM table.
 */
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
