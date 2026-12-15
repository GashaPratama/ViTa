<?php

namespace App\Services;

use App\Models\User;

class WorkBalanceMetrics
{
    /** @return array{activeWorkHours: float, weeklyFocusMinutes: int, weeklyRecoveryMinutes: int} */
    public function forUser(User $user): array
    {
        return [
            'activeWorkHours' => (float) $user->workTasks()
                ->whereIn('status', ['pending', 'scheduled'])
                ->sum('estimated_hours'),
            'weeklyFocusMinutes' => (int) $user->activeSchedules()
                ->where('category', 'deep_work')->unfinished()->sum('duration_minutes'),
            'weeklyRecoveryMinutes' => (int) $user->activeSchedules()
                ->where('category', 'gym')
                ->whereBetween('completed_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->sum('duration_minutes'),
        ];
    }
}
