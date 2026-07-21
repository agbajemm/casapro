<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveEstate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        \App\Modules\Core\Console\AuditVerifyCommand::class,
        \App\Modules\Core\Console\AuditAnchorCommand::class,
        \App\Modules\Core\Console\ApprovalsNudgeCommand::class,
        \App\Modules\Messaging\Console\PurgeAgedMessagesCommand::class,
        \App\Modules\Badge\Console\RotateBadgeTokensCommand::class,
        \App\Modules\Wifi\Console\WifiRotationRemindersCommand::class,
        \App\Modules\Deliveries\Console\CustodyAgingSweepCommand::class,
        \App\Modules\Deliveries\Console\PurgeDeliveryPiiCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'estate' => ResolveEstate::class,
        ]);

        // Tenant scope MUST bind before route-model binding resolves models,
        // or a cross-estate id leaks through implicit binding (B1 isolation
        // finding; the runtime pin in the Core module remains as belt and
        // braces).
        $middleware->priority([
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\Auth\Middleware\Authenticate::class,
            ResolveEstate::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
