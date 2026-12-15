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
        Schema::table('gym_recommendations', function (Blueprint $table) {
            $table->enum('activity_category', ['gym', 'deep_work'])
                ->default('gym')
                ->after('workout_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gym_recommendations', function (Blueprint $table) {
            $table->dropColumn('activity_category');
        });
    }
};
