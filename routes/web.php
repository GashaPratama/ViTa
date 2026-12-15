<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GymApprovalController;
use App\Http\Controllers\HealthProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\WorkTaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'landing'])->name('home');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('register.store');
Route::get('/email/verify', [AuthController::class, 'showEmailVerificationForm'])
    ->name('email.verification.form');
Route::post('/email/verify', [AuthController::class, 'verifyEmail'])
    ->middleware('throttle:10,1')
    ->name('email.verification.verify');
Route::post('/email/verification/resend', [AuthController::class, 'resendVerificationCode'])
    ->middleware('throttle:3,1')
    ->name('email.verification.resend');
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/schedules/work', [ScheduleController::class, 'work'])->name('schedules.work');
    Route::get('/schedules/sport', [ScheduleController::class, 'sport'])->name('schedules.sport');
    Route::patch('/schedules/{schedule}/complete', [ScheduleController::class, 'complete'])->name('schedules.complete');
    Route::get('/schedules/sport/calendar.ics', [GymApprovalController::class, 'downloadSportCalendar'])->name('schedules.sport.calendar');
    Route::get('/approvals', [GymApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/work-tasks', [WorkTaskController::class, 'store'])->name('work-tasks.store');
    Route::patch('/work-tasks/{workTask}/toggle', [WorkTaskController::class, 'toggle'])->name('work-tasks.toggle');
    Route::delete('/work-tasks/{workTask}', [WorkTaskController::class, 'destroy'])->name('work-tasks.destroy');
    Route::get('/health-profile', [HealthProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/health-profile', [HealthProfileController::class, 'update'])->name('profile.update');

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
});
