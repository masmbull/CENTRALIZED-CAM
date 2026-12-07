<?php

namespace App\Providers;

use App\Models\Camera;
use App\Models\Device;
use App\Models\Location;
use App\Models\User;
use App\Policies\CameraPolicy;
use App\Policies\DevicePolicy;
use App\Policies\LocationPolicy;
use App\Policies\UserPolicy;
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
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(Device::class, DevicePolicy::class);
        Gate::policy(Camera::class, CameraPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Gate::define('stream.any', [CameraPolicy::class, 'streamAny']);
    }
}

