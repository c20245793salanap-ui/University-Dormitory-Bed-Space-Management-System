<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            if (class_exists('Laravel\\Telescope\\TelescopeServiceProvider')) {
                $this->app->register('Laravel\\Telescope\\TelescopeServiceProvider');
            }
        }

        $this->configureRateLimiting();
        $this->configureExceptionPages();
    }

    private function configureExceptionPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            if ($response->statusCode() !== 429) {
                return null;
            }

            $retryAfterSeconds = max(1, (int) $response->response->headers->get('Retry-After', 60));

            return $response
                ->render('Errors/TooManyRequests', ['retryAfterSeconds' => $retryAfterSeconds])
                ->withSharedData();
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by($this->authThrottleKey($request));
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            return Limit::perMinute(5)->by($this->authThrottleKey($request));
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });
    }

    private function authThrottleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip());
    }
}
