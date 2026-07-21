<?php

namespace App\Modules\HQ\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates every /hq/* route on the platform hq_admin role (core.md 6, b1.md item 1).
 * hq_admin lives on the HQ sentinel team id 0 (DECISIONS.md), outside estate
 * scope, so a tenant user or any non-hq token gets 403. HQ routes bypass tenancy.
 */
class EnsureHqAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        if (! $user->hasRole('hq_admin')) {
            abort(403, 'HQ access required.');
        }

        return $next($request);
    }
}
