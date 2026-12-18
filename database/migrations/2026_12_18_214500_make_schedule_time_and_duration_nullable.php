<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gym_recommendations', function (Blueprint $table): void {
            $table->time('start_time')->nullable()->change();
            $table->unsignedSmallInteger('duration_minutes')->nullable()->change();
        });

        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->time('start_time')->nullable()->change();
            $table->unsignedSmallInteger('duration_minutes')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('gym_recommendations', function (Blueprint $table): void {
            $table->time('start_time')->nullable(false)->change();
            $table->unsignedSmallInteger('duration_minutes')->nullable(false)->change();
        });

        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->time('start_time')->nullable(false)->change();
            $table->unsignedSmallInteger('duration_minutes')->nullable(false)->change();
        });
    }
};
