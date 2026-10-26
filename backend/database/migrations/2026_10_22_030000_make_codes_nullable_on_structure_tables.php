<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dorms', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
        });

        Schema::table('buildings', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
        });

        Schema::table('floors', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
        });

        Schema::table('beds', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('beds', function (Blueprint $table) {
            $table->string('code')->nullable(false)->change();
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->string('code')->nullable(false)->change();
        });

        Schema::table('floors', function (Blueprint $table) {
            $table->string('code')->nullable(false)->change();
        });

        Schema::table('buildings', function (Blueprint $table) {
            $table->string('code')->nullable(false)->change();
        });

        Schema::table('dorms', function (Blueprint $table) {
            $table->string('code')->nullable(false)->change();
        });
    }
};
