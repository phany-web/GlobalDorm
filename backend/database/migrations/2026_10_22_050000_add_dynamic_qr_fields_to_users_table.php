<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('dynamic_check_in_token', 64)->nullable()->index()->after('check_in_token');
            $table->decimal('qr_latitude', 10, 7)->nullable()->after('dynamic_check_in_token');
            $table->decimal('qr_longitude', 10, 7)->nullable()->after('qr_latitude');
            $table->timestamp('qr_generated_at')->nullable()->after('qr_longitude');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'dynamic_check_in_token',
                'qr_latitude',
                'qr_longitude',
                'qr_generated_at',
            ]);
        });
    }
};
