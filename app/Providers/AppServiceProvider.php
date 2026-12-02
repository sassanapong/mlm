<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        // @adminCan('cs.edit_upline') ... @endadminCan
        \Illuminate\Support\Facades\Blade::if('adminCan', function ($keys) {
            return \App\Services\AdminPermission::can((array) $keys);
        });
        // @adminCanRoute(['CustomerAll', 'check_doc']) ... @endadminCanRoute — แสดงถ้าเข้าได้อย่างน้อยหนึ่ง route
        \Illuminate\Support\Facades\Blade::if('adminCanRoute', function ($routes) {
            return \App\Services\AdminPermission::canAnyRoute((array) $routes);
        });
    }
}
