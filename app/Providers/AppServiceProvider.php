<?php

namespace App\Providers;

use App\Mail\Transports\BrevoApiTransport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        if (str_starts_with(strtolower((string) config('app.url')), 'https://')) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', function (array $config = []): BrevoApiTransport {
            return new BrevoApiTransport(
                apiKey: (string) ($config['api_key'] ?? config('services.brevo.api_key', '')),
            );
        });

        RateLimiter::for('portal-login', function (Request $request): Limit {
            $key = Str::transliterate(
                Str::lower($request->string('email')->trim()->toString()).'|'.$request->ip()
            );

            return Limit::perMinute(5)->by($key);
        });
    }
}
