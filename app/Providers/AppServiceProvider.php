<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\AiQuotaService;
use App\Services\ApprovalRecommendationGrouper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(ApprovalRecommendationGrouper $approvalGrouper, AiQuotaService $aiQuotaService): void
    {
        Setting::hydrateVitaConfig();

        View::composer('layouts.app', function (ViewContract $view) use ($approvalGrouper, $aiQuotaService): void {
            $user = Auth::user();
            $view->with('pendingCount', $user ? $approvalGrouper->pendingCount($user) : 0);
            $view->with('aiQuota', $user ? $aiQuotaService->getUsageToday($user) : null);
        });
    }
}
