<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One Bakong transfer is booked on a bill once - enforced by the database,
 * not only by a "does it exist yet?" query that two simultaneous checks can
 * both pass.
 *
 * The key is its own column rather than a unique index on reference_number:
 * the office's manual form may legitimately repeat a receipt number on one
 * bill (two instalments), so only idempotent (Bakong) payments fill it.
 * NULLs never collide, so every manual payment stays allowed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('idempotency_key')->nullable()->after('reference_number');
        });

        // Backfill existing Bakong payments. If the race already booked one
        // transfer twice, only the earliest row gets the key, so the index
        // below can be created; the extra rows are left for the office to see.
        DB::table('payments')
            ->whereNotNull('reference_number')
            ->where('notes', 'like', 'Bakong KHQR%')
            ->selectRaw('MIN(id) as id')
            ->groupBy('bill_id', 'reference_number')
            ->pluck('id')
            ->chunk(500)
            ->each(fn ($ids) => DB::table('payments')
                ->whereIn('id', $ids->all())
                ->update(['idempotency_key' => DB::raw('reference_number')]));

        Schema::table('payments', function (Blueprint $table) {
            $table->unique(['bill_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['bill_id', 'idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
