<?php

use App\Http\Controllers\ActiveScheduleController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\Auth\PasswordResetOtpController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GymApprovalController;
use App\Http\Controllers\HealthProfileController;
use App\Http\Controllers\PlanCheckoutController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\VibotController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\WorkTaskController;
use App\Http\Middleware\ArchiveMissedSchedules;
use App\Http\Middleware\EnsureEmailIsVerified;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'landing'])->name('home');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware(['guest', 'throttle:10,1'])
    ->name('register.store');
Route::get('/email/verify', [AuthController::class, 'showEmailVerificationForm'])
    ->name('email.verification.form');
Route::post('/email/verify', [AuthController::class, 'verifyEmail'])
    ->middleware('throttle:10,1')
    ->name('email.verification.verify');
Route::post('/email/verification/resend', [AuthController::class, 'resendVerificationCode'])
    ->middleware('throttle:3,1')
    ->name('email.verification.resend');
Route::middleware('guest')->group(function (): void {
    Route::get('/forgot-password', [PasswordResetOtpController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetOtpController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [PasswordResetOtpController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetOtpController::class, 'update'])
        ->middleware('throttle:10,1')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureEmailIsVerified::class, ArchiveMissedSchedules::class])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('/plans/checkout', [PlanCheckoutController::class, 'store'])->name('plans.checkout');
    Route::get('/plans/checkout/{invoice}', [PlanCheckoutController::class, 'show'])->name('plans.checkout.show');
    Route::post('/plans/checkout/{invoice}/pay', [PlanCheckoutController::class, 'pay'])->name('plans.checkout.pay');
    Route::get('/schedules/work', [ScheduleController::class, 'work'])->name('schedules.work');
    Route::get('/schedules/sport', [ScheduleController::class, 'sport'])->name('schedules.sport');
    Route::get('/schedules/leisure', [ScheduleController::class, 'leisure'])->name('schedules.leisure');
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/teams/{team}/report/pdf', [TeamController::class, 'reportPdf'])->name('teams.report.pdf');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::post('/teams/join', [TeamController::class, 'join'])->name('teams.join');
    Route::post('/teams/{team}/regenerate-code', [TeamController::class, 'regenerateCode'])->name('teams.regenerate-code');
    Route::patch('/teams/{team}/members/{member}/promote', [TeamController::class, 'promote'])->name('teams.members.promote');
    Route::delete('/teams/{team}/members/{member}', [TeamController::class, 'removeMember'])->name('teams.members.remove');
    Route::post('/schedules/manual', [ActiveScheduleController::class, 'storeManual'])->name('schedules.manual.store');
    Route::patch('/schedules/{schedule}/complete', [ActiveScheduleController::class, 'complete'])->name('schedules.complete');
    Route::patch('/schedules/{schedule}/reschedule', [ActiveScheduleController::class, 'reschedule'])->name('schedules.reschedule');
    Route::delete('/schedules/{schedule}', [ActiveScheduleController::class, 'cancel'])->name('schedules.cancel');
    Route::get('/schedules/sport/calendar.ics', [GymApprovalController::class, 'downloadSportCalendar'])->name('schedules.sport.calendar');
    Route::get('/approvals', [GymApprovalController::class, 'index'])->name('approvals.index');
    Route::get('/vibot', [VibotController::class, 'index'])->name('vibot.index');
    Route::post('/vibot/send', [VibotController::class, 'send'])
        ->middleware('throttle:20,1')->name('vibot.send');
    Route::delete('/vibot/{conversation}', [VibotController::class, 'destroy'])->name('vibot.destroy');
    Route::patch('/vibot/{conversation}/rename', [VibotController::class, 'rename'])->name('vibot.rename');
    Route::patch('/vibot/{conversation}/pin', [VibotController::class, 'togglePin'])->name('vibot.pin');
    Route::post('/approvals/batch-approve', [GymApprovalController::class, 'batchApprove'])
        ->name('approvals.batch-approve');
    Route::post('/approvals/batch-reject', [GymApprovalController::class, 'batchReject'])
        ->name('approvals.batch-reject');
    Route::post('/work-tasks', [WorkTaskController::class, 'store'])->name('work-tasks.store');
    Route::post('/work-tasks/{workTask}/schedule', [WorkTaskController::class, 'schedule'])->name('work-tasks.schedule');
    Route::patch('/work-tasks/{workTask}/toggle', [WorkTaskController::class, 'toggle'])->name('work-tasks.toggle');
    Route::delete('/work-tasks/{workTask}', [WorkTaskController::class, 'destroy'])->name('work-tasks.destroy');
    Route::get('/health-profile', [HealthProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/health-profile', [HealthProfileController::class, 'update'])->name('profile.update');
    Route::post('/health-profile/avatar', [HealthProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/health-profile/avatar', [HealthProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::post('/profile/phone/send-otp', [HealthProfileController::class, 'sendPhoneOtp'])
        ->middleware('throttle:5,1')
        ->name('profile.phone.send-otp');
    Route::post('/profile/phone/verify-otp', [HealthProfileController::class, 'verifyPhoneOtp'])
        ->middleware('throttle:5,1')
        ->name('profile.phone.verify-otp');

    Route::get('/gym-approvals', [GymApprovalController::class, 'index'])->name('gym.index');
    Route::post('/gym-approvals/{rec}/approve', [GymApprovalController::class, 'approve'])
        ->name('gym-approvals.approve');
    Route::post('/gym-approvals/{rec}/reject', [GymApprovalController::class, 'reject'])
        ->name('gym-approvals.reject');
    Route::get('/calendar.ics', [GymApprovalController::class, 'downloadCalendar'])
        ->name('calendar.download');

    Route::post('/agent/interact', [AgentController::class, 'interact'])
        ->middleware('throttle:20,1')
        ->name('agent.interact');
    Route::post('/agent/personalize', [AgentController::class, 'personalize'])
        ->middleware('throttle:5,1')
        ->name('agent.personalize');
    Route::post('/agent/daily-meal-plan', [AgentController::class, 'dailyMealPlan'])
        ->middleware('throttle:10,1')
        ->name('agent.daily-meal-plan');
    Route::post('/vita/burnout-override', [AgentController::class, 'burnoutOverride'])
        ->middleware('throttle:10,1')
        ->name('vita.burnout-override');
    Route::match(['get', 'post'], '/vita/speak', [AgentController::class, 'speak'])
        ->middleware('throttle:30,1')
        ->name('vita.speak');
    Route::post('/vita/realtime/session', [AgentController::class, 'createRealtimeSession'])
        ->middleware('throttle:20,1')
        ->name('vita.realtime.session');
    Route::post('/vita/realtime/tool', [AgentController::class, 'executeRealtimeTool'])
        ->middleware('throttle:30,1')
        ->name('vita.realtime.tool');
    Route::post('/assistant/usage', [AgentController::class, 'recordUsage'])
        ->middleware('throttle:60,1')
        ->name('assistant.usage');
    Route::post('/vita/analyze-file', [AgentController::class, 'analyzeFile'])
        ->middleware('throttle:15,1')
        ->name('vita.analyze-file');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/tokens', [AdminController::class, 'tokens'])->name('tokens');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    Route::post('/users/{user}/plan', [AdminController::class, 'updatePlan'])->name('users.update-plan');
    Route::post('/users/{user}/reset-quota', [AdminController::class, 'resetQuota'])->name('users.reset-quota');
    Route::post('/users/{user}/role', [AdminController::class, 'updateRole'])->name('users.update-role');
});

Route::post('/api/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])
    ->middleware('throttle:20,1')
    ->name('webhooks.whatsapp');