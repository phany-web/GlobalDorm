<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The scan window.
     *
     * Attendance is decided purely by when a code is scanned relative to the
     * session start:
     *
     *   0 - late_after minutes    On time
     *   late_after - closes_after Late
     *   after closes_after        the scanner stops accepting anything at all
     *
     * `late_after` already existed; it becomes the boundary between On time and
     * Late rather than the only threshold, and the new `closes_after` is the
     * cut-off that closes scanning on its own.
     */
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->unsignedInteger('closes_after')->default(30)->after('late_after');
        });

        // The On time / Late boundary becomes 20 minutes. Existing rows keep
        // whatever they were created with; only the default for new meetings
        // and the column itself are brought in line.
        Schema::table('meetings', function (Blueprint $table) {
            $table->unsignedInteger('late_after')->default(20)->change();
        });
    }

    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn('closes_after');
        });
    }
};
