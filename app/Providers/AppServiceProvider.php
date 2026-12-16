<?php

namespace App\Providers;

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
    public function boot(ApprovalRecommendationGrouper $approvalGrouper): void
    {
        View::composer('layouts.app', function (ViewContract $view) use ($approvalGrouper): void {
            $user = Auth::user();
            $view->with('pendingCount', $user ? $approvalGrouper->pendingCount($user) : 0);
        });
    }
}
