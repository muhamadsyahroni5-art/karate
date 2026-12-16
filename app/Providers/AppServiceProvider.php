<?php

namespace App\Providers;

use App\Models\Dojo;
use App\Models\Indicator;
use App\Models\IndicatorCategory;
use App\Models\IndicatorNorm;
use App\Models\RadarProfile;
use App\Models\User;
use App\Policies\AdminResourcePolicy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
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
        Carbon::setLocale(config('app.locale', 'id'));

        Gate::policy(Indicator::class, AdminResourcePolicy::class);
        Gate::policy(IndicatorCategory::class, AdminResourcePolicy::class);
        Gate::policy(IndicatorNorm::class, AdminResourcePolicy::class);
        Gate::policy(RadarProfile::class, AdminResourcePolicy::class);
        Gate::policy(User::class, AdminResourcePolicy::class);
        Gate::policy(Dojo::class, AdminResourcePolicy::class);
    }
}
