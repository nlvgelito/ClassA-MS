<?php

namespace App\Providers;

use App\Http\Responses\Auth\RoleBasedLoginResponse;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind custom LoginResponse for unified login routing
        $this->app->bind(LoginResponse::class, RoleBasedLoginResponse::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
