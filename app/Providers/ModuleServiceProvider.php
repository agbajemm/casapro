<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Orchestrator-owned module loader (PLAYBOOK Section 2.14).
 *
 * Auto-registers, for every directory under app/Modules/{Name}:
 * - routes.php   -> web middleware group
 * - api.php      -> api middleware group (modules declare their own /api/v1 prefixes)
 * - Database/Migrations -> migration path
 * - Policies/    -> conventional policy auto-discovery is left to Laravel; modules
 *                   may also register policies in a Providers/ service provider.
 *
 * Builders never edit shared route files; they only add files inside their module.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulesPath = app_path('Modules');

        if (! File::isDirectory($modulesPath)) {
            return;
        }

        foreach (File::directories($modulesPath) as $modulePath) {
            $web = $modulePath.DIRECTORY_SEPARATOR.'routes.php';
            $api = $modulePath.DIRECTORY_SEPARATOR.'api.php';
            $migrations = $modulePath.DIRECTORY_SEPARATOR.'Database'.DIRECTORY_SEPARATOR.'Migrations';

            if (File::exists($web)) {
                Route::middleware('web')->group($web);
            }

            if (File::exists($api)) {
                Route::middleware('api')->group($api);
            }

            if (File::isDirectory($migrations)) {
                $this->loadMigrationsFrom($migrations);
            }
        }
    }
}
