<?php

use App\Providers\AppServiceProvider;
use App\Providers\DriverServiceProvider;
use App\Providers\ModuleServiceProvider;

return [
    AppServiceProvider::class,
    DriverServiceProvider::class,
    ModuleServiceProvider::class,
    \App\Modules\AI\Providers\AiServiceProvider::class,
];
