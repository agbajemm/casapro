<?php

namespace App\Modules\Access\Support;

use App\Modules\Core\Models\PersonalAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Authorization and step-up helpers shared by B3 controllers. Policy checks return
 * the canonical { error: { code: "forbidden" } } envelope. steppedUp() reads the
 * server-side window on the acting token (SECURITY.md 3), never a client assertion,
 * and denies under impersonation.
 */
trait HandlesModuleAuth
{
    protected function allows(Request $request, string $ability, mixed ...$args): bool
    {
        return Gate::forUser($request->user())->allows($ability, $args);
    }

    protected function policyAllows(Request $request, string $policyClass, string $method, mixed ...$args): bool
    {
        return (bool) app($policyClass)->{$method}($request->user(), ...$args);
    }

    protected function steppedUp(Request $request): bool
    {
        $token = $request->user()?->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return false;
        }

        if ($token->isImpersonation()) {
            return false;
        }

        return $token->isSteppedUp();
    }
}
