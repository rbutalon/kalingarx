<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CaregiverVerificationController;
use App\Http\Controllers\CareRequestController;
use App\Http\Controllers\CareTeamController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoseLogController;
use App\Http\Controllers\MedicationController;
use App\Http\Controllers\MedicationScheduleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// reject invalid or oversized ids before passing them to integer arguments.
Route::pattern('id', '[1-9][0-9]{0,17}');
Route::pattern('member', '[1-9][0-9]{0,17}');

// react shares the web session and csrf protection.
Route::middleware('web')->group(function () {
    // authentication: session, registration, sign-in, recovery, and sign-out.
    Route::get('session', [AuthenticatedSessionController::class, 'show']);

    Route::middleware('guest')->group(function () {
        Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1,register:');
        Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1,login:');
        Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1,password-email:');
        Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1,password-reset:');
    });

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');

    // caregiver verification: the signed email link also works before sign-in.
    Route::get('verify-caregiver/{user}/{hash}', [CaregiverVerificationController::class, 'verify'])
        ->name('caregiver.verify')->middleware(['signed:relative', 'throttle:20,1,caregiver-verify:']);

    Route::middleware('auth')->scopeBindings()->group(function () {
        // account settings.
        Route::patch('profile', [ProfileController::class, 'update'])->middleware('throttle:5,1,profile:');
        Route::put('password', [PasswordController::class, 'update'])->middleware('throttle:5,1,password-change:');

        // notifications: inbox, preferences, and read status.
        Route::prefix('notifications')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index');
            Route::put('preferences', 'preferences');
            Route::patch('read-all', 'readAll');
            Route::patch('{id}/read', 'read');
        });

        // care team: verification, connection requests, and linked members.
        Route::post('caregiver/verification', [CaregiverVerificationController::class, 'resend'])->middleware('throttle:1,1,verification-email:');
        Route::prefix('care-team')->controller(CareRequestController::class)->group(function () {
            Route::get('search', 'search')->middleware('throttle:45,1,care-search:');
            Route::get('requests', 'index');
            Route::patch('requests/{id}', 'accept');
            Route::delete('requests/{id}', 'dismiss');
            Route::post('/', 'store')->middleware('throttle:15,1,care-request:');
        });
        Route::apiResource('care-team', CareTeamController::class)
            ->only(['index', 'destroy'])
            ->parameters(['care-team' => 'member']);

        // journal views: patient dashboard and calendar.
        Route::get('patients/{patient}/journal', [DashboardController::class, 'index'])->can('view-journal', 'patient');
        Route::get('calendar', CalendarController::class);

        // dose recording: only the owning patient can update a dose.
        Route::apiResource('doses', DoseLogController::class)
            ->only('update')
            ->middleware('can:update,dose');

        // medications and schedules: separate read/write access, scoped to their parents.
        Route::apiResource('patients.medications', MedicationController::class)
            ->middlewareFor(['index', 'show'], 'can:view-journal,patient')
            ->middlewareFor(['store', 'update', 'destroy'], 'can:manage-journal,patient');
        Route::apiResource('patients.medications.schedules', MedicationScheduleController::class)
            ->only(['store', 'update', 'destroy'])
            ->middleware('can:manage-journal,patient');
    });
});
