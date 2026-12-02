<?php

namespace App\Providers;

use App\Policies\MedicationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('view-journal', [MedicationPolicy::class, 'viewJournal']);
        Gate::define('manage-journal', [MedicationPolicy::class, 'manage']);
    }
}
