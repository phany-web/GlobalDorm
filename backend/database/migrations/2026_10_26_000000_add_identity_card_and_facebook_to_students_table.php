<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The identity card itself, instead of a dorm number the student typed in.
 *
 * A self-registered student writes down the number printed on their identity
 * card and photographs both sides of it; the office reads them in Approvals
 * before the account is let in. `student_id` stays exactly as it was - it is
 * the register number the invoices, the export and the lists already use - but
 * it is now generated for a self-registered student rather than asked for, and
 * an admin may still correct it from Students.
 *
 * `facebook` is the account the office reaches a student on when the phone does
 * not answer; it is filled in from the profile page after registration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('identity_card_number')->nullable()->unique()->after('student_id');
            $table->string('identity_card_front')->nullable()->after('identity_card_number');
            $table->string('identity_card_back')->nullable()->after('identity_card_front');
            $table->string('facebook')->nullable()->after('identity_card_back');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['identity_card_number']);
            $table->dropColumn([
                'identity_card_number',
                'identity_card_front',
                'identity_card_back',
                'facebook',
            ]);
        });
    }
};
