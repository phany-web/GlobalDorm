<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
            $table->string('title')->nullable()->after('bill_number');
            $table->string('target_role')->nullable()->after('title');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->nullable()->change();
        });

        // Backfill user_id on bills from students table
        DB::statement('UPDATE bills JOIN students ON bills.student_id = students.id SET bills.user_id = students.user_id WHERE bills.user_id IS NULL');

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->nullable()->change();
        });

        // Backfill user_id on payments from students table
        DB::statement('UPDATE payments JOIN students ON payments.student_id = students.id SET payments.user_id = students.user_id WHERE payments.user_id IS NULL');
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'title', 'target_role']);
        });
    }
};
