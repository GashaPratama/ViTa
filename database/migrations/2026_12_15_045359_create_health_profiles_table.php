<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('health_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('age');
            $table->decimal('weight_kg', 5, 2);
            $table->decimal('height_cm', 5, 2);
            $table->time('wake_time');
            $table->time('sleep_time');
            $table->time('screen_start');
            $table->time('screen_end');
            $table->time('breakfast_time');
            $table->time('lunch_time');
            $table->time('dinner_time');
            $table->unsignedInteger('daily_food_budget')->default(50000);
            $table->enum('fitness_goal', ['weight_loss', 'maintenance', 'muscle_gain', 'burnout_recovery']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_profiles');
    }
};
