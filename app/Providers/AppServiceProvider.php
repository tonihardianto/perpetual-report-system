<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;



class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
        Schema::defaultStringLength(191);
        // Aplikasi di subfolder di belakang reverse proxy (mis. APP_URL=http://host/apotek):
        // proxy membuang prefix, jadi URL & link pagination harus dibangun dari APP_URL.
        if (parse_url(config('app.url'), PHP_URL_PATH)) {
            URL::forceRootUrl(config('app.url'));
        }
        Paginator::currentPathResolver(fn () => url()->current());
        Paginator::useBootstrapFive();


    }
}
