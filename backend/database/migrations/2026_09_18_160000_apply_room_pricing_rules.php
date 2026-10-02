<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $prices = [
            'room_rate_solo' => '60',
            'room_rate_shared' => '10',
            'water_rate' => '2.5',
        ];

        foreach ($prices as $key => $value) {
            $existing = DB::table('settings')->where('key', $key)->first();

            if ($existing) {
                DB::table('settings')->where('key', $key)->update(['value' => $value, 'group' => 'billing', 'updated_at' => $now]);
            } else {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'group' => 'billing',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('rooms')->where('monthly_rent', 80)->update(['monthly_rent' => 60]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'water_rate')->update(['value' => '5']);
        DB::table('settings')->whereIn('key', ['room_rate_solo', 'room_rate_shared'])->delete();

        DB::table('rooms')->where('monthly_rent', 60)->update(['monthly_rent' => 80]);
    }
};
