<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
    public function boot(): void
    {
        \App\Models\CareTask::observe(\App\Observers\CareNotificationObserver::class);
        \App\Models\HomeCareTask::observe(\App\Observers\CareNotificationObserver::class);
        \App\Models\Appointment::observe(\App\Observers\CareNotificationObserver::class);
        \App\Models\ClinicalAlert::observe(\App\Observers\CareNotificationObserver::class);
        \App\Models\DischargePlan::observe(\App\Observers\CareNotificationObserver::class);
    }
}
