<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        // Paksa penggunaan HTTPS jika diakses lewat Ngrok/Production
        if (env('APP_ENV') !== 'local' || str_contains(env('APP_URL'), 'ngrok')) {
            URL::forceScheme('https');
        }
    }
}
