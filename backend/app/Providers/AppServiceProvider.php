<?php

namespace App\Providers;

use App\Mail\BrevoTransport;
use App\Policies\MedicationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Mail::extend('brevo', fn (array $config) => new BrevoTransport($config));

        Gate::define('view-journal', [MedicationPolicy::class, 'viewJournal']);
        Gate::define('manage-journal', [MedicationPolicy::class, 'manage']);
    }
}
