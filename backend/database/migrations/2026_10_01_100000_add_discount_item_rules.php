<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A discount can now be given on one cost at a time.
 *
 * Until now each of the three discounts was one rule over the whole invoice:
 * "10% off everything". The office asked for it cost by cost instead - $2 off
 * the rent and 10% off the electricity side by side - so every discount now
 * carries its own rules, keyed by the cost they belong to:
 *
 *   {"monthly_rent": {"type": "amount", "value": 2}, "electricity": {...}}
 *
 * A discount saved before this change carries no rules at all: the type and the
 * value it was saved with are then read as one rule over every cost, which is
 * exactly what they always meant, so nothing has to be migrated.
 *
 * The invoice keeps its own copy of the breakdown (bills.discount_lines), cost
 * by cost, so a bill printed today still says what came off what.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_discounts', function (Blueprint $table) {
            $table->json('rules')->nullable()->after('discount_value');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->json('discount_rules')->nullable()->after('discount_value');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->json('discount_lines')->nullable()->after('personal_discount');
        });
    }

    public function down(): void
    {
        Schema::table('monthly_discounts', function (Blueprint $table) {
            $table->dropColumn('rules');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('discount_rules');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('discount_lines');
        });
    }
};
