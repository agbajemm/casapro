<?php

namespace App\Modules\Wifi\Http\Controllers;

use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Wifi\Models\WifiCredentialView;
use App\Modules\Wifi\Policies\WifiCredentialViewPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Reveal audit list (wifi.md 2.4). Admin only. */
class WifiCredentialViewController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! app(WifiCredentialViewPolicy::class)->viewAny($request->user())) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->paginated(
            WifiCredentialView::query()->with('viewer', 'credential.network')->orderByDesc('id')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (WifiCredentialView $v) => [
                'id' => $v->id,
                'credential_id' => $v->credential_id,
                'network_ssid' => $v->credential?->network?->ssid,
                'viewer' => $v->viewer ? ['id' => $v->viewer->id, 'name' => $v->viewer->name] : null,
                'scope' => $v->scope,
                'stepped_up' => (bool) $v->stepped_up,
                'revealed_at' => $v->revealed_at?->toIso8601String(),
            ],
        );
    }
}
