<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('depos', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });

        Schema::table('vehicle_settings', function (Blueprint $table) {
            $table->string('password_hash')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('depos', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
        });

        Schema::table('vehicle_settings', function (Blueprint $table) {
            $table->string('password_hash')->nullable(false)->change();
        });
    }
};
