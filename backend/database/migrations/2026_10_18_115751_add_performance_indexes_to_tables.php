<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->index(['student_id', 'status'], 'idx_bills_student_status');
            $table->index(['status', 'created_at'], 'idx_bills_status_created');
            $table->index(['month', 'year'], 'idx_bills_month_year');
            $table->index(['due_date'], 'idx_bills_due_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'paid_at'], 'idx_payments_status_paid_at');
            $table->index(['student_id', 'paid_at'], 'idx_payments_student_paid_at');
            $table->index('payment_method', 'idx_payments_method');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'is_read', 'created_at'], 'idx_notif_user_read_created');
        });

        Schema::table('beds', function (Blueprint $table) {
            $table->index(['room_id', 'status'], 'idx_beds_room_status');
            $table->index('status', 'idx_beds_status');
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->index(['floor_id', 'room_number'], 'idx_rooms_floor_room');
        });

        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_maint_status_created');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->index(['status', 'full_name'], 'idx_students_status_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropIndex('idx_bills_student_status');
            $table->dropIndex('idx_bills_status_created');
            $table->dropIndex('idx_bills_month_year');
            $table->dropIndex('idx_bills_due_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_payments_status_paid_at');
            $table->dropIndex('idx_payments_student_paid_at');
            $table->dropIndex('idx_payments_method');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('idx_notif_user_read_created');
        });

        Schema::table('beds', function (Blueprint $table) {
            $table->dropIndex('idx_beds_room_status');
            $table->dropIndex('idx_beds_status');
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropIndex('idx_rooms_floor_room');
        });

        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropIndex('idx_maint_status_created');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('idx_students_status_name');
        });
    }
};
