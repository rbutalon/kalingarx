<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CareTeamController;
use App\Http\Controllers\CareRequestController;
use App\Http\Controllers\CaregiverVerificationController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoseLogController;
use App\Http\Controllers\MedicationController;
use App\Http\Controllers\MedicationScheduleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// The React client uses the same CSRF-protected session as the web routes.
Route::middleware('web')->group(function () {
    Route::get('verify-caregiver/{user}/{hash}', [CaregiverVerificationController::class, 'verify'])
        ->name('caregiver.verify')->middleware(['signed:relative', 'throttle:20,1']);
    Route::get('session', [AuthenticatedSessionController::class, 'show']);

    Route::middleware('guest')->group(function () {
        Route::post('register', [RegisteredUserController::class, 'store']);
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
        Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1');
        Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1');
    });

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');
    Route::middleware('auth')->scopeBindings()->group(function () {
        Route::patch('profile', [ProfileController::class, 'update']);
        Route::put('password', [PasswordController::class, 'update']);
        Route::get('care-team', [CareTeamController::class, 'index']);
        Route::get('calendar', CalendarController::class);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::put('notifications/preferences', [NotificationController::class, 'preferences']);
        Route::patch('notifications/read-all', [NotificationController::class, 'readAll']);
        Route::patch('notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id');
        Route::post('caregiver/verification', [CaregiverVerificationController::class, 'resend'])->middleware('throttle:3,1');
        Route::get('care-team/search', [CareRequestController::class, 'search'])->middleware('throttle:45,1');
        Route::get('care-team/requests', [CareRequestController::class, 'index']);
        Route::patch('care-team/requests/{id}', [CareRequestController::class, 'accept'])->whereNumber('id');
        Route::delete('care-team/requests/{id}', [CareRequestController::class, 'dismiss'])->whereNumber('id');
        Route::post('care-team', [CareRequestController::class, 'store'])->middleware('throttle:15,1');
        Route::delete('care-team/{member}', [CareTeamController::class, 'destroy'])->whereNumber('member');
        Route::patch('doses/{dose}', [DoseLogController::class, 'update'])->can('update', 'dose');
        Route::get('patients/{patient}/journal', [DashboardController::class, 'index'])->can('view-journal', 'patient');
        Route::get('patients/{patient}/medications', [MedicationController::class, 'index'])->can('view-journal', 'patient');
        Route::get('patients/{patient}/medications/{medication}', [MedicationController::class, 'show'])->can('view-journal', 'patient');
        Route::prefix('patients/{patient}/medications')->middleware('can:manage-journal,patient')->group(function () {
            Route::post('/', [MedicationController::class, 'store']);
            Route::patch('{medication}', [MedicationController::class, 'update']);
            Route::delete('{medication}', [MedicationController::class, 'destroy']);
            Route::post('{medication}/schedules', [MedicationScheduleController::class, 'store']);
            Route::patch('{medication}/schedules/{schedule}', [MedicationScheduleController::class, 'update']);
            Route::delete('{medication}/schedules/{schedule}', [MedicationScheduleController::class, 'destroy']);
        });
    });
});
