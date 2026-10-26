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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_suspended')->default(false)->after('approval_status');
            $table->timestamp('suspended_until')->nullable()->after('is_suspended');
            $table->text('suspended_reason')->nullable()->after('suspended_until');
            $table->timestamp('suspended_at')->nullable()->after('suspended_reason');
            $table->unsignedBigInteger('suspended_by')->nullable()->after('suspended_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_suspended',
                'suspended_until',
                'suspended_reason',
                'suspended_at',
                'suspended_by',
            ]);
        });
    }
};
