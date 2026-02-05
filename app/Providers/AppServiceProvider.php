<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\JwtService;
use App\Services\RsaService;
use App\Services\DetectorDispositivoService;
use App\Services\MenuService;

class AppServiceProvider extends ServiceProvider
{

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(JwtService::class, function ($app) {
            return new JwtService();
        });

        $this->app->singleton(RsaService::class, function ($app) {
            return new RsaService();
        });

        $this->app->singleton(DetectorDispositivoService::class, function ($app) {
            return new DetectorDispositivoService();
        });

        $this->app->singleton(MenuService::class, function ($app) {
            return new MenuService();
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
