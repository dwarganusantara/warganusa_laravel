<?php

namespace App\Providers;

use App\Services\PublicContent;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PublicContent::class);
    }

    public function boot(): void
    {
        require_once app_path('Support/dwn_helpers.php');
        RateLimiter::for('dwn-public-posts', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('dwn-checkout', fn (Request $request) => Limit::perMinute(8)->by($request->ip()));
        RateLimiter::for('dwn-proof', fn (Request $request) => Limit::perMinutes(5, 5)->by($request->ip()));
    }
}
