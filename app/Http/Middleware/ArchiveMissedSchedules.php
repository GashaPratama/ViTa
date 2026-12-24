<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ArchiveMissedSchedules
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $now = now(config('app.timezone'));

        DB::transaction(function () use ($user, $now): void {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $schedules = $user->activeSchedules()
                ->with('gymRecommendation')
                ->whereIn('category', ['gym', 'deep_work', 'leisure', 'eye_break'])
                ->unfinished()
                ->lockForUpdate()
                ->get();

            foreach ($schedules as $schedule) {
                $occurrence = $schedule->plannedOccurrence();
                if ($occurrence->lessThan($now)) {
                    $schedule->update(['missed_at' => $occurrence]);
                }
            }

            $user->workTasks()
                ->where('status', 'scheduled')
                ->whereDoesntHave('recommendations.activeSchedule', function ($query): void {
                    $query->where('category', 'deep_work')->unfinished();
                })
                ->update(['status' => 'pending']);
        });

        return $next($request);
    }
}
