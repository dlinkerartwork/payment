<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\MikroTikService;

class MikroTikServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('MikroTik', function () {
            return new MikroTikService();
        });
    }
}
