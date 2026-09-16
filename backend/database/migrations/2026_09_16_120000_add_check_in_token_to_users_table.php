<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every person carries their own attendance QR code, which the office scans
     * at the meeting. It is per user rather than per meeting, so the same code
     * keeps working month after month and can be printed onto a card.
     *
     * Nullable on purpose: existing accounts mint theirs the first time they
     * open the page, so nobody has to be backfilled.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('check_in_token', 64)->nullable()->unique()->after('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['check_in_token']);
            $table->dropColumn('check_in_token');
        });
    }
};
