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
        Schema::table('active_schedules', function (Blueprint $table) {
            $table->enum('category', ['gym', 'eye_break', 'meal_reminder', 'deep_work'])
                ->default('gym')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('active_schedules')->where('category', 'deep_work')->exists()) {
            throw new RuntimeException(
                'Cannot remove deep_work while active schedules still use that category.',
            );
        }

        Schema::table('active_schedules', function (Blueprint $table) {
            $table->enum('category', ['gym', 'eye_break', 'meal_reminder'])
                ->default('gym')
                ->change();
        });
    }
};
