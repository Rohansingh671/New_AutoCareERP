<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Share the company date system ('ad' or 'bs') with all views
        View::composer('*', function ($view) {
            if (auth()->check()) {
                $company = auth()->user()->company;
                $dateSystem = $company?->settings['date_system'] ?? 'ad';
            } else {
                $dateSystem = 'ad';
            }
            $view->with('dateSystem', $dateSystem);
        });
    }
}
