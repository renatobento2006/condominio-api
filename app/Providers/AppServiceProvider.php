<?php

namespace App\Providers;

use App\Models\Apartment;
use App\Models\Assembly;
use App\Models\Fee;
use App\Models\Incident;
use App\Policies\ApartmentPolicy;
use App\Policies\AssemblyPolicy;
use App\Policies\FeePolicy;
use App\Policies\IncidentPolicy;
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
        Gate::define('admin-only', fn ($user) => method_exists($user, 'isAdmin') && $user->isAdmin());

        Gate::policy(Apartment::class, ApartmentPolicy::class);
        Gate::policy(Assembly::class, AssemblyPolicy::class);
        Gate::policy(Fee::class, FeePolicy::class);
        Gate::policy(Incident::class, IncidentPolicy::class);
    }
}
