<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A standing discount that belongs to one student.
 *
 * The office sets it once - from Create Invoice, by clicking the student - and
 * the price list applies it to that student's monthly bill: a fixed amount in
 * dollars, or a percentage of what they owe for the month. It only ever lowers
 * the bill, and it can never make a bill negative.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // none | amount | percent
            $table->string('discount_type', 20)->default('none')->after('status');
            $table->decimal('discount_value', 10, 2)->default(0)->after('discount_type');
            $table->string('discount_note', 255)->nullable()->after('discount_value');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'discount_value', 'discount_note']);
        });
    }
};
