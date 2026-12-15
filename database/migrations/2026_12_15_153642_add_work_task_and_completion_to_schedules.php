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
        Schema::table('gym_recommendations', function (Blueprint $table): void {
            $table->foreignId('work_task_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->timestamp('completed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('active_schedules', function (Blueprint $table): void {
            $table->dropColumn('completed_at');
        });

        Schema::table('gym_recommendations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('work_task_id');
        });
    }
};
