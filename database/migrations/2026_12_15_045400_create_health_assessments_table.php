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
        Schema::create('health_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('bmi_value', 4, 2);
            $table->string('bmi_status');
            $table->decimal('sleep_hours', 4, 2);
            $table->decimal('screen_hours', 4, 2);
            $table->unsignedTinyInteger('fatigue_score');
            $table->string('meal_pattern_status');
            $table->unsignedInteger('recommended_calories');
            $table->text('ai_summary')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_assessments');
    }
};
