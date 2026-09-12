<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Self-registered students start as "pending" and can only sign in
            // once an admin confirms them. Existing / seeded accounts default
            // to "approved" so nobody gets locked out by this migration.
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])
                ->default('approved')
                ->after('role');

            $table->timestamp('approved_at')->nullable()->after('approval_status');

            // Plain column (deliberately NO foreign key) so this migration
            // also runs against MyISAM tables, which reject FK constraints.
            $table->unsignedBigInteger('approved_by')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'approved_at', 'approved_by']);
        });
    }
};
