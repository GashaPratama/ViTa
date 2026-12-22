<?php

use App\Models\User;
use App\Services\VitaAgentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('vita:generate-daily-meals', function (VitaAgentService $agent): int {
    $failed = 0;
    User::query()->whereNotNull('email_verified_at')->whereHas('healthProfile')
        ->whereDoesntHave('mealPlans', fn ($query) => $query->whereDate('plan_date', today()))
        ->chunkById(100, function ($users) use ($agent, &$failed): void {
            foreach ($users as $user) {
                try {
                    $agent->generateDailyMealPlan($user);
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            }
        });

    if ($failed > 0) {
        $this->error("Menu otomatis gagal untuk {$failed} pengguna; periksa log aplikasi.");

        return 1;
    }

    return 0;
})->purpose('Generate missing daily meal plans');

Schedule::command('vita:generate-daily-meals')->hourly()->withoutOverlapping()->runInBackground();
Schedule::command('vita:send-wa-reminders')->everyMinute()->withoutOverlapping();
