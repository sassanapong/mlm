<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * This namespace is applied to your controller routes.
     *
     * In addition, it is set as the URL generator's root namespace.
     *
     * @var string
     */
    protected $namespace = 'App\Http\Controllers';

    /**
     * The path to the "home" route for your application.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        // จำกัดความถี่ SalePage (ต่อ IP): กันยิงรัว/บอท — ทุกชุดตอบ 429 เมื่อเกิน
        RateLimiter::for('sp-view', function (Request $r) {
            return [Limit::perMinute(90)->by('v-m|' . $r->ip()), Limit::perHour(1200)->by('v-h|' . $r->ip())];
        });
        RateLimiter::for('sp-track', function (Request $r) {
            return [Limit::perMinute(8)->by('t-m|' . $r->ip()), Limit::perHour(60)->by('t-h|' . $r->ip())];
        });
        RateLimiter::for('sp-order', function (Request $r) {
            return [Limit::perMinute(4)->by('o-m|' . $r->ip()), Limit::perHour(20)->by('o-h|' . $r->ip())];
        });

        parent::boot();
    }

    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function map()
    {
        $this->mapApiRoutes();

        $this->mapWebRoutes();

        //
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     *
     * @return void
     */
    protected function mapWebRoutes()
    {
        Route::middleware('web')
             ->namespace($this->namespace)
             ->group(base_path('routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     *
     * @return void
     */
    protected function mapApiRoutes()
    {
        Route::prefix('api')
             ->middleware('api')
             ->namespace($this->namespace)
             ->group(base_path('routes/api.php'));
    }
}
