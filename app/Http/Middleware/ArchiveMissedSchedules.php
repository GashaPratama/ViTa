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
                ->whereIn('category', ['gym', 'deep_work', 'leisure'])
                ->unfinished()
                ->lockForUpdate()
                ->get();

            foreach ($schedules as $schedule) {
                $occurrence = $schedule->plannedOccurrence();
                if ($occurrence->lessThan($now)) {
                    $schedule->update(['missed_at' => $occurrence]);
                }
            }
        });

        return $next($request);
    }
}
