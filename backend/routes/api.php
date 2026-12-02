<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CareTeamController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoseLogController;
use App\Http\Controllers\MedicationController;
use App\Http\Controllers\MedicationScheduleController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// The React client uses the same CSRF-protected session as the web routes.
Route::middleware('web')->group(function () {
    Route::get('session', [AuthenticatedSessionController::class, 'show']);

    Route::middleware('guest')->group(function () {
        Route::post('register', [RegisteredUserController::class, 'store']);
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
    });

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');
    Route::middleware('auth')->scopeBindings()->group(function () {
        Route::patch('profile', [ProfileController::class, 'update']);
        Route::put('password', [PasswordController::class, 'update']);
        Route::get('care-team', [CareTeamController::class, 'index']);
        Route::post('care-team', [CareTeamController::class, 'store'])->middleware('throttle:15,1');
        Route::delete('care-team/{caregiver}', [CareTeamController::class, 'destroy']);
        Route::patch('doses/{dose}', [DoseLogController::class, 'update'])->can('update', 'dose');
        Route::get('patients/{patient}/journal', [DashboardController::class, 'index'])->can('view-journal', 'patient');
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
