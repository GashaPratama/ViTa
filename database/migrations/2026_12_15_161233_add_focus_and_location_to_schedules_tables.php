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
        foreach (['gym_recommendations', 'active_schedules'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('focus_area')->nullable();
                $table->string('location')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['gym_recommendations', 'active_schedules'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(['focus_area', 'location']);
            });
        }
    }
};
