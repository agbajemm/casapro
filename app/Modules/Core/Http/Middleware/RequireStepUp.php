<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Models\PersonalAccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces a fresh server-side step-up window on sensitive actions
 * (SECURITY.md Section 3). The window lives on the acting token
 * (stepped_up_until), never client-asserted. An impersonation token is denied
 * these actions outright, regardless of any armed window (SEC-P2-02).
 */
class RequireStepUp
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var PersonalAccessToken|null $token */
        $token = $request->user()?->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return $this->deny('required');
        }

        if ($token->isImpersonation()) {
            return $this->deny('denied_under_impersonation');
        }

        if (! $token->isSteppedUp()) {
            return $this->deny('required');
        }

        return $next($request);
    }

    private function deny(string $reason): Response
    {
        return response()->json([
            'error' => [
                'code' => 'forbidden',
                'message' => 'Step-up authentication required.',
                'fields' => ['step_up' => $reason],
            ],
        ], 403);
    }
}
