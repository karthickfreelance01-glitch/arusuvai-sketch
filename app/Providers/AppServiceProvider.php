<?php

namespace App\Providers;

use App\Support\PlanStore;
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
        // Plans & prices come from the plans table (Admin → Plans & Prices)
        config(['arusuvai.plans' => PlanStore::all()]);
    }
}
