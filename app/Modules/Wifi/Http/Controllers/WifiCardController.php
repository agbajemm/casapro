<?php

namespace App\Modules\Wifi\Http\Controllers;

use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Wifi\Models\WifiNetwork;
use App\Modules\Wifi\Policies\WifiCardPolicy;
use App\Modules\Wifi\Services\WifiCardService;
use App\Modules\Wifi\Services\WifiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Connectivity Card (wifi.md 2.3). NO-TENANT: cards resolve from the caller's
 * active occupancy scopes. The card never carries the plaintext password.
 */
class WifiCardController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request, WifiCardService $cards): JsonResponse
    {
        if (! app(WifiCardPolicy::class)->viewOwn($request->user())) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($cards->cardsFor($request->user()));
    }

    public function show(Request $request, int $network, WifiCardService $cards): JsonResponse
    {
        $all = $cards->cardsFor($request->user());
        $card = collect($all)->firstWhere('network_id', $network);

        if (! $card) {
            return $this->error('not_found', 'No card for this network.', [], 404);
        }

        return $this->data($card);
    }

    public function shareGuest(Request $request, int $network): JsonResponse
    {
        $net = WifiNetwork::withoutEstateScope()->find($network);
        if (! $net) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! app(WifiCardPolicy::class)->shareGuest($request->user(), $net)) {
            return $this->error('forbidden', 'This network is not shareable.', [], 403);
        }

        return $this->data([
            'ssid' => $net->ssid,
            'wifi_qr' => WifiService::qr($net->ssid, $net->security_type),
            'share_note' => 'Guest WiFi for '.(\App\Modules\Core\Models\Estate::find($net->estate_id)?->name ?? 'the estate').'.',
            'expires_at' => null,
        ]);
    }
}
