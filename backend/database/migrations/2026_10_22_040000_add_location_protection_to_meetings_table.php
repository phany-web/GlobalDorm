<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('location');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->unsignedInteger('radius_meters')->default(100)->after('longitude');
            $table->boolean('require_location')->default(false)->after('radius_meters');
        });

        Schema::table('meeting_attendances', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('marked_by');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->unsignedInteger('distance_meters')->nullable()->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'radius_meters', 'require_location']);
        });

        Schema::table('meeting_attendances', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'distance_meters']);
        });
    }
};
