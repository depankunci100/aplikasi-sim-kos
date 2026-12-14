<?php

namespace App\Providers;

use App\Routing\OpaqueUrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('url', function ($app) {
            $routes = $app['router']->getRoutes();
            $app->instance('routes', $routes);

            $request = $app->rebinding('request', function ($app, $request) {
                $app['url']->setRequest($request);
            }) ?? Request::create($app['config']['app.url'] ?? 'http://localhost');

            return new OpaqueUrlGenerator(
                $routes,
                $request,
                $app['config']['app.asset_url']
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
