<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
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
        // Navy redesign overrides: a view in resources/views/navy/ takes the place of the view with
        // the same name (today only partials/site/footer). Remove this line to go back to the originals.
        View::getFinder()->prependLocation(resource_path('views/navy'));
    }
}
