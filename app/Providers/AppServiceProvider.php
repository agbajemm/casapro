<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One tenant context per request lifecycle (PLAYBOOK Section 4).
        // scoped() resets between requests/jobs so a queued worker never
        // leaks one estate's context into another's job.
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        //
    }
}
