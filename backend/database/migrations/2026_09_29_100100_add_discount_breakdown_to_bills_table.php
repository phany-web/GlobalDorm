<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
