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
        Schema::table('health_profiles', function (Blueprint $table): void {
            $table->enum('fitness_goal', ['weight_loss', 'weight_gain', 'maintenance', 'muscle_gain', 'burnout_recovery'])
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('health_profiles')->where('fitness_goal', 'weight_gain')->exists()) {
            throw new RuntimeException(
                'Cannot remove weight_gain while health profiles still use that fitness goal.',
            );
        }

        Schema::table('health_profiles', function (Blueprint $table): void {
            $table->enum('fitness_goal', ['weight_loss', 'maintenance', 'muscle_gain', 'burnout_recovery'])
                ->change();
        });
    }
};
