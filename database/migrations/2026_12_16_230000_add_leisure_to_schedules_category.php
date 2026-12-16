<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->enum('category', ['gym', 'eye_break', 'meal_reminder', 'deep_work', 'leisure'])
                ->default('gym')
                ->change();
        });

        Schema::table('gym_recommendations', function (Blueprint $table): void {
            $table->enum('activity_category', ['gym', 'deep_work', 'eye_break', 'meal_reminder', 'leisure'])
                ->default('gym')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('active_schedules')->where('category', 'leisure')->exists()) {
            throw new RuntimeException(
                'Cannot remove leisure while active schedules still use that category.',
            );
        }

        if (DB::table('gym_recommendations')->where('activity_category', 'leisure')->exists()) {
            throw new RuntimeException(
                'Cannot remove leisure while recommendations still use that category.',
            );
        }

        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->enum('category', ['gym', 'eye_break', 'meal_reminder', 'deep_work'])
                ->default('gym')
                ->change();
        });

        Schema::table('gym_recommendations', function (Blueprint $table): void {
            $table->enum('activity_category', ['gym', 'deep_work', 'eye_break', 'meal_reminder'])
                ->default('gym')
                ->change();
        });
    }
};
