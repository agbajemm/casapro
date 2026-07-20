<?php

namespace App\Http\Middleware;

use App\Modules\Core\Models\Estate;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current estate per PLAYBOOK Section 4.3 and binds it to TenantContext.
 *
 * Resolution order:
 * 1. Route parameter {estate} (slug) on /e/{slug}/... web routes (dev), or subdomain in production.
 * 2. X-Estate-Id header on API routes.
 *
 * API callers must have an active membership in the estate, else 403.
 */
class ResolveEstate
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $estate = $this->fromRouteParameter($request)
            ?? $this->fromSubdomain($request)
            ?? $this->fromHeader($request);

        if (! $estate) {
            abort(404, 'Estate not found.');
        }

        if ($request->is('api/*')) {
            $user = $request->user();

            if (! $user || ! $user->belongsToEstate($estate->id)) {
                abort(403, 'You do not have access to this estate.');
            }
        }

        $this->context->set($estate);

        // Spatie teams mode: scope permission checks to this estate.
        if (app()->bound(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($estate->id);
        }

        return $next($request);
    }

    private function fromRouteParameter(Request $request): ?Estate
    {
        $param = $request->route('estate');

        if ($param instanceof Estate) {
            return $param;
        }

        return is_string($param)
            ? Estate::where('slug', $param)->first()
            : null;
    }

    private function fromSubdomain(Request $request): ?Estate
    {
        $host = $request->getHost();
        $baseDomain = config('casapro.tenant_base_domain');

        if (! $baseDomain || ! str_ends_with($host, '.'.$baseDomain)) {
            return null;
        }

        $slug = str_replace('.'.$baseDomain, '', $host);

        return $slug !== '' ? Estate::where('slug', $slug)->first() : null;
    }

    private function fromHeader(Request $request): ?Estate
    {
        $id = $request->header('X-Estate-Id');

        return $id ? Estate::find((int) $id) : null;
    }
}
