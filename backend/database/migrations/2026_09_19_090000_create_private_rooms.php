<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Private rooms: one bed per room, so a single student has the place to
 * themselves. They are priced like any other room - whoever lives there pays
 * the whole room rate plus the whole electricity bill and every other fee.
 *
 * Two private rooms are added to every floor (P1, P2). The office can add more
 * from Admin -> Rooms by creating a room with a capacity of 1.
 */
return new class extends Migration
{
    /** Room numbers created on every floor. */
    private const PRIVATE_ROOMS = ['P1', 'P2'];

    public function up(): void
    {
        $now = now();

        foreach (DB::table('floors')->orderBy('id')->get() as $floor) {
            foreach (self::PRIVATE_ROOMS as $number) {
                $code = $floor->code.'-'.$number;

                if (DB::table('rooms')->where('code', $code)->exists()) {
                    continue;
                }

                $roomId = DB::table('rooms')->insertGetId([
                    'floor_id' => $floor->id,
                    'room_number' => $number,
                    'code' => $code,
                    'capacity' => 1,
                    'monthly_rent' => 60,
                    'description' => 'Private room - one bed, single occupancy',
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('beds')->insert([
                    'room_id' => $roomId,
                    'bed_number' => '1',
                    'code' => $code.'-B1',
                    'status' => 'available',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('floors')->get() as $floor) {
            foreach (self::PRIVATE_ROOMS as $number) {
                $room = DB::table('rooms')->where('code', $floor->code.'-'.$number)->first();

                if (! $room) {
                    continue;
                }

                // MyISAM tables do not cascade, so the beds and any student
                // pointing at them are released first.
                $bedIds = DB::table('beds')->where('room_id', $room->id)->pluck('id');
                DB::table('students')->whereIn('bed_id', $bedIds)->update(['bed_id' => null]);
                DB::table('beds')->where('room_id', $room->id)->delete();
                DB::table('rooms')->where('id', $room->id)->delete();
            }
        }
    }
};
