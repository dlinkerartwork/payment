<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

class MikroTik extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'mikrotik';
    }
}
