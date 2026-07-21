<?php

namespace App\Modules\Shortlet\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Shortlet\Http\Requests\AcceptRulesRequest;
use App\Modules\Shortlet\Http\Requests\SubmitIdentityRequest;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\HouseRuleAcceptance;
use App\Modules\Shortlet\Services\ProvisioningService;
use App\Modules\Shortlet\Services\StayerIdentityService;
use App\Modules\Shortlet\Support\HandlesModuleAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stayer web session under /stay/* (shortlet.md). Authenticated by the OTP token
 * with a restricted ability set. Each route asserts the token's stay:{occupancy}
 * ability matches this booking (SEC-P2-05), independent of Policy detail.
 */
class StaySessionController extends ApiController
{
    use HandlesModuleAuth;

    public function show(Request $request, int $id, ProvisioningService $provisioning): JsonResponse
    {
        $booking = $this->guard($request, $id);
        if ($booking instanceof JsonResponse) {
            return $booking;
        }

        return $this->data($this->sessionView($booking, $provisioning));
    }

    public function submitIdentity(SubmitIdentityRequest $request, int $id, StayerIdentityService $service): JsonResponse
    {
        $booking = $this->guard($request, $id);
        if ($booking instanceof JsonResponse) {
            return $booking;
        }

        $service->submit($booking, $request->user(), $request->validated());

        return $this->data([
            'verification_state' => 'pending',
            'driver' => 'IdentityDriver',
            'message' => 'Identity received, under review.',
        ], status: 202);
    }

    public function houseRules(Request $request, int $id): JsonResponse
    {
        $booking = $this->guard($request, $id);
        if ($booking instanceof JsonResponse) {
            return $booking;
        }

        return $this->data([
            'booking_id' => $booking->id,
            'house_rules' => $booking->listing?->house_rules,
            'house_rules_version' => (int) ($booking->listing?->house_rules_version ?? 1),
            'accepted' => $booking->houseRuleAcceptances()->exists(),
        ]);
    }

    public function acceptRules(AcceptRulesRequest $request, int $id): JsonResponse
    {
        $booking = $this->guard($request, $id);
        if ($booking instanceof JsonResponse) {
            return $booking;
        }

        $version = (int) ($booking->listing?->house_rules_version ?? 1);
        $acceptance = HouseRuleAcceptance::create([
            'estate_id' => $booking->estate_id,
            'booking_id' => $booking->id,
            'signature_name' => $request->validated()['signature_name'],
            'house_rules_version' => $version,
            'ip_address' => $request->ip(),
            'accepted_at' => now(),
        ]);

        return $this->data([
            'accepted_at' => $acceptance->accepted_at->toIso8601String(),
            'house_rules_version' => $version,
        ]);
    }

    /**
     * Resolve the booking, assert the caller is the stayer, and assert the token
     * ability matches this booking. Returns the Booking or an error JsonResponse.
     */
    private function guard(Request $request, int $id): Booking|JsonResponse
    {
        $booking = Booking::find($id);
        if (! $booking) {
            return $this->error('not_found', 'Booking not found.', [], 404);
        }

        // Ability boundary: the token must be scoped to this booking's occupancy.
        if (! $this->tokenActsForBooking($request, $booking->occupancy_id)) {
            return $this->error('forbidden', 'This session is not scoped to that booking.', [], 403);
        }

        if (! $this->policyAllows($request, \App\Modules\Shortlet\Policies\StaySessionPolicy::class, 'view', $booking)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $booking;
    }

    private function sessionView(Booking $booking, ProvisioningService $provisioning): array
    {
        $accepted = $booking->houseRuleAcceptances()->exists();

        $view = [
            'booking_id' => $booking->id,
            'status' => $booking->status,
            'check_in' => $booking->check_in->toDateString(),
            'check_out' => $booking->check_out->toDateString(),
            'verification_state' => $booking->verification_state,
            'steps' => [
                'identity' => in_array($booking->verification_state, ['verified'], true) ? 'done' : 'required',
                'house_rules' => $accepted ? 'done' : 'required',
            ],
            'provisioning' => null,
        ];

        if ($booking->status === 'checked_in') {
            $view['provisioning'] = $provisioning->stayerProvisioning($booking);
        }

        return $view;
    }
}
