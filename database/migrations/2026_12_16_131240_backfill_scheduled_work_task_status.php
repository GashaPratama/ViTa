<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $workTaskIds = DB::table('gym_recommendations as recommendation')
            ->join('active_schedules as schedule', 'schedule.gym_recommendation_id', '=', 'recommendation.id')
            ->where('recommendation.activity_category', 'deep_work')
            ->where('recommendation.status', 'approved')
            ->whereNotNull('recommendation.work_task_id')
            ->pluck('recommendation.work_task_id')
            ->unique()
            ->values();

        if ($workTaskIds->isNotEmpty()) {
            DB::table('work_tasks')
                ->whereIn('id', $workTaskIds)
                ->where('status', 'pending')
                ->update(['status' => 'scheduled']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Statuses are operational data and cannot be safely reverted without undoing later user actions.
    }
};
