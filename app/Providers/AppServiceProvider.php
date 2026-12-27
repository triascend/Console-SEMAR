<?php

namespace App\Providers;

use App\Support\UrlMasker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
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
        }

        Inertia::resolveUrlUsing(function (Request $request): string {
            $uri = $request->getRequestUri();

            return UrlMasker::maskIfEnabled($uri);
        });

        Vite::prefetch(concurrency: 3);
    }
}
