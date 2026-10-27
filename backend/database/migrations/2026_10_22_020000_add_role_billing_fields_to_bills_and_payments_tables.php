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
        DB::table('bills')
            ->whereNull('user_id')
            ->whereNotNull('student_id')
            ->update(['user_id' => DB::raw('(select students.user_id from students where students.id = bills.student_id)')]);

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->nullable()->change();
        });

        // Backfill user_id on payments from students table
        DB::table('payments')
            ->whereNull('user_id')
            ->whereNotNull('student_id')
            ->update(['user_id' => DB::raw('(select students.user_id from students where students.id = payments.student_id)')]);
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
