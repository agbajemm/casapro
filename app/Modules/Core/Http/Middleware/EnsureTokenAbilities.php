<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hard token-ability boundary (SECURITY.md 6.4, CONVENTIONS.md auth). A restricted
 * stayer OTP token (abilities stay:{booking_id}, me:badge, me:wifi) is rejected on
 * any full-resident/staff/HQ surface with 403, independent of Policy detail.
 *
 * Usage: ->middleware(EnsureTokenAbilities::class.':full') requires a full token
 * (ability '*'); ->middleware(EnsureTokenAbilities::class.':me:badge') requires a
 * specific ability.
 */
class EnsureTokenAbilities
{
    public function handle(Request $request, Closure $next, string $ability = 'full'): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        $required = $ability === 'full' ? '*' : $ability;

        if (! $user->tokenCan($required)) {
            return response()->json([
                'error' => [
                    'code' => 'forbidden',
                    'message' => 'This token is not permitted on this resource.',
                ],
            ], 403);
        }

        return $next($request);
    }
}
