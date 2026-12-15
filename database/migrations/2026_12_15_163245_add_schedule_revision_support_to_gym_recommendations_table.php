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
        Schema::table('gym_recommendations', function (Blueprint $table) {
            $table->enum('activity_category', ['gym', 'deep_work', 'eye_break', 'meal_reminder'])
                ->default('gym')->change();
            $table->boolean('is_revision')->default(false);
            $table->foreignId('replaces_active_schedule_id')->nullable()
                ->constrained('active_schedules')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('gym_recommendations')->whereIn('activity_category', ['eye_break', 'meal_reminder'])->exists()) {
            throw new RuntimeException('Cannot remove reminder categories while recommendations still use them.');
        }
        if (DB::table('gym_recommendations')->where('is_revision', true)->exists()) {
            throw new RuntimeException('Cannot remove revision links while revision history exists.');
        }

        Schema::table('gym_recommendations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replaces_active_schedule_id');
            $table->dropColumn('is_revision');
            $table->enum('activity_category', ['gym', 'deep_work'])->default('gym')->change();
        });
    }
};
