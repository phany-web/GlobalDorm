<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('gender');

            // One vehicle per student: none | motorcycle | bicycle
            $table->enum('vehicle_type', ['none', 'motorcycle', 'bicycle'])
                ->default('none')
                ->after('position');

            $table->string('vehicle_plate')->nullable()->after('vehicle_type');
            $table->string('vehicle_model')->nullable()->after('vehicle_plate');
            $table->string('vehicle_photo_1')->nullable()->after('vehicle_model');
            $table->string('vehicle_photo_2')->nullable()->after('vehicle_photo_1');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'date_of_birth',
                'vehicle_type',
                'vehicle_plate',
                'vehicle_model',
                'vehicle_photo_1',
                'vehicle_photo_2',
            ]);
        });
    }
};
