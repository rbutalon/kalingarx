<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

// The React client uses the same CSRF-protected session as the web routes.
Route::middleware('web')->group(function () {
    Route::get('session', [AuthenticatedSessionController::class, 'show']);

    Route::middleware('guest')->group(function () {
        Route::post('register', [RegisteredUserController::class, 'store']);
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
    });

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');
});
