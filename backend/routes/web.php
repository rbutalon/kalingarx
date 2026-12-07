<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MedicationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'web'])->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/plans/{patient}', [MedicationController::class, 'plan'])->can('view-journal', 'patient')->name('patients.plan');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:5,1,profile:')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:5,1,account-delete:')->name('profile.destroy');
});

require __DIR__.'/auth.php';
