<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The two halves of the discount line on an invoice.
 *
 * A bill keeps one `discounts` figure, because that is what the total due is
 * worked out from. These two columns remember where the figure came from, so
 * the invoice can show the office - and the student - which discount took what
 * off:
 *
 *   month_discounts   - the room-wide and individual discounts. They only ever
 *                       apply to the month they were given for: the rent, the
 *                       water, the electricity and the other fees of it.
 *   personal_discount - the student's comprehensive discount, the one that also
 *                       reaches the late fees and the arrears.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->decimal('month_discounts', 10, 2)->default(0)->after('discounts');
            $table->decimal('personal_discount', 10, 2)->default(0)->after('month_discounts');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['month_discounts', 'personal_discount']);
        });
    }
};
