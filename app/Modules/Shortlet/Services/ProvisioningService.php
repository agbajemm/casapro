<?php

namespace App\Modules\Shortlet\Services;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\BookingConfirmed;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Events\BookingProvisioned;
use App\Modules\Shortlet\Events\ShortletCheckedIn;
use App\Modules\Shortlet\Events\ShortletCheckout;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\BookingCredential;
use App\Modules\Shortlet\Seams\GateCodeMinter;
use App\Modules\Shortlet\Seams\StayerBadgeIssuer;
use App\Modules\Shortlet\Seams\TurnoverTickets;
use App\Modules\Shortlet\Seams\WifiCardIssuer;
use Illuminate\Support\Facades\DB;

/**
 * Composes the stayer credential stack at check-in through the sibling module
 * Services (Access, Badge, WiFi) and runs the revocation sweep at checkout
 * (shortlet.md). Each child Service mints/revokes and writes its own audit row;
 * this service records a single composed booking.provisioned anchor (SEC-P2-11)
 * and never stores plaintext codes (the reveal boundary).
 */
class ProvisioningService
{
    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $dispatcher,
        private GateCodeMinter $gate,
        private StayerBadgeIssuer $badge,
        private WifiCardIssuer $wifi,
        private TurnoverTickets $tickets,
    ) {}

    /**
     * Provision the stack. Idempotent via a status guard: a second call does not
     * re-mint or re-bill; it returns the stored references (code null).
     *
     * @return array{payload:array<string,mixed>, replayed:bool}
     */
    public function checkIn(Booking $booking): array
    {
        if ($booking->status === 'checked_in') {
            return ['payload' => $this->storedProvisioning($booking), 'replayed' => true];
        }

        return DB::transaction(function () use ($booking) {
            $unit = $booking->unit;
            $estate = Estate::find($booking->estate_id);
            $unitLabel = $unit?->label ?? ('Unit '.$booking->unit_id);
            $estateName = $estate?->name ?? 'Estate';
            $expiresAt = $booking->check_out->copy()->setTime(12, 0)->toIso8601String();
            $windowStart = $booking->check_in->copy()->setTime(12, 0)->toIso8601String();

            $gate = $this->gate->mintStayCode($booking->estate_id, $booking->unit_id, $windowStart, $expiresAt);
            $badge = $this->badge->issue($booking->estate_id, $booking->unit_id, $booking->stayer_name, $unitLabel, $estateName, $expiresAt);
            $wifi = $this->wifi->issueCard($booking->estate_id, $booking->unit_id, $expiresAt);

            // Persist references only; never the plaintext code / password.
            $this->recordCredential($booking, 'gate_code', $gate['reference'], [
                'window_start' => $gate['window_start'], 'window_end' => $gate['window_end'], 'max_uses' => $gate['max_uses'],
            ]);
            $this->recordCredential($booking, 'badge', $badge['reference'], [
                'type' => $badge['type'], 'verify_url' => $badge['verify_url'], 'expires_at' => $badge['expires_at'], 'token' => $badge['token'],
            ]);
            $this->recordCredential($booking, 'wifi', $wifi['reference'], [
                'ssid' => $wifi['ssid'], 'expires_at' => $wifi['expires_at'], 'wifi_qr' => $wifi['wifi_qr'],
            ]);

            // Encrypted stayer-only secrets: readable in the check-in response
            // and the stayer's own session, never on owner/manager reads.
            $booking->forceFill([
                'status' => 'checked_in',
                'checked_in_at' => now(),
                'stayer_secrets' => [
                    'gate_code' => $gate['code'],
                    'gate_qr_token' => $gate['qr_token'],
                    'wifi_reveal_token' => $wifi['reveal_token'],
                ],
            ])->save();

            // Single composed audit anchor referencing the child issuances.
            $this->audit->write(
                action: 'booking.provisioned',
                estateId: $booking->estate_id,
                actorId: auth()->id(),
                subjectType: Booking::class,
                subjectId: $booking->id,
                payload: [
                    'badge_ref' => $badge['reference'],
                    'gate_code_ref' => $gate['reference'],
                    'wifi_card_ref' => $wifi['reference'],
                ],
            );

            $this->dispatcher->dispatch(new BookingConfirmed($booking->estate_id, ['booking_id' => $booking->id]));
            $this->dispatcher->dispatch(new ShortletCheckedIn($booking->estate_id, ['booking_id' => $booking->id]));
            $this->dispatcher->dispatch(new BookingProvisioned($booking->estate_id, [
                'booking_id' => $booking->id, 'badge_ref' => $badge['reference'],
                'gate_code_ref' => $gate['reference'], 'wifi_card_ref' => $wifi['reference'],
            ]));

            $payload = [
                'badge' => [
                    'type' => $badge['type'], 'token' => $badge['token'], 'name' => $booking->stayer_name,
                    'unit_label' => $unitLabel, 'estate' => $estateName,
                    'verify_url' => $badge['verify_url'], 'expires_at' => $badge['expires_at'],
                ],
                'gate_code' => [
                    'code' => $gate['code'], 'qr_token' => $gate['qr_token'],
                    'window_start' => $gate['window_start'], 'window_end' => $gate['window_end'], 'max_uses' => $gate['max_uses'],
                ],
                'wifi_card' => [
                    'ssid' => $wifi['ssid'], 'reveal_token' => $wifi['reveal_token'],
                    'wifi_qr' => $wifi['wifi_qr'], 'expires_at' => $wifi['expires_at'],
                ],
                'welcome_pack' => $this->welcomePack($booking, $estate),
            ];

            return ['payload' => $payload, 'replayed' => false];
        });
    }

    /**
     * Checkout revocation sweep: void code, revoke badge, expire WiFi card, close
     * the occupancy, kill the stayer token, and auto-create a turnover ticket.
     */
    public function checkout(Booking $booking): array
    {
        if ($booking->status === 'checked_out') {
            return ['turnover' => null, 'replayed' => true];
        }

        return DB::transaction(function () use ($booking) {
            foreach ($booking->credentials()->where('status', 'active')->get() as $cred) {
                match ($cred->kind) {
                    'gate_code' => $this->gate->revoke($booking->estate_id, $cred->reference),
                    'badge' => $this->badge->revoke($booking->estate_id, $cred->reference),
                    'wifi' => $this->wifi->expire($booking->estate_id, $cred->reference),
                    default => null,
                };
                $cred->forceFill([
                    'status' => $cred->kind === 'wifi' ? 'expired' : 'revoked',
                    'revoked_at' => now(),
                ])->save();
            }

            // Close the bounded shortlet_guest occupancy (close, never delete).
            if ($booking->occupancy_id) {
                UnitOccupancy::where('id', $booking->occupancy_id)
                    ->update(['status' => 'closed', 'ends_at' => now(), 'close_reason' => 'shortlet_checkout']);
            }

            // Kill the stayer OTP token(s): they expire at checkout (SECURITY.md 4.4).
            if ($booking->stayer_user_id) {
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', \App\Models\User::class)
                    ->where('tokenable_id', $booking->stayer_user_id)
                    ->delete();
            }

            $turnover = $this->tickets->createTurnover(
                $booking->estate_id, $booking->unit_id, $booking->id,
                'Turnover clean after shortlet checkout, unit '.($booking->unit?->label ?? $booking->unit_id),
            );

            $booking->forceFill(['status' => 'checked_out', 'checked_out_at' => now(), 'stayer_secrets' => null])->save();

            $this->audit->write(
                action: 'shortlet.checkout',
                estateId: $booking->estate_id,
                actorId: auth()->id(),
                subjectType: Booking::class,
                subjectId: $booking->id,
                payload: ['turnover_ref' => $turnover['reference'] ?? null],
            );

            // Fires the revocation sweep + cleaner turnover + deposit inspection
            // prompt stock automation (PLAYBOOK 7A; consumed by Deposits).
            $this->dispatcher->dispatch(new ShortletCheckout($booking->estate_id, [
                'booking_id' => $booking->id, 'unit_id' => $booking->unit_id, 'occupancy_id' => $booking->occupancy_id,
            ]));

            return ['turnover' => $turnover, 'replayed' => false];
        });
    }

    private function recordCredential(Booking $booking, string $kind, string $reference, array $meta): void
    {
        BookingCredential::updateOrCreate(
            ['estate_id' => $booking->estate_id, 'booking_id' => $booking->id, 'kind' => $kind],
            ['status' => 'active', 'reference' => $reference, 'meta' => $meta, 'revoked_at' => null],
        );
    }

    /** Owner/manager and idempotent-replay shape: references only, code null. */
    public function storedProvisioning(Booking $booking): array
    {
        $byKind = $booking->credentials()->get()->keyBy('kind');
        $badge = $byKind->get('badge');
        $gate = $byKind->get('gate_code');
        $wifi = $byKind->get('wifi');

        return [
            'badge' => $badge ? [
                'type' => 'STAYER', 'status' => $badge->status,
                'verify_url' => $badge->meta['verify_url'] ?? null, 'expires_at' => $badge->meta['expires_at'] ?? null,
            ] : null,
            'gate_code' => $gate ? [
                'status' => $gate->status, 'code' => null,
                'window_start' => $gate->meta['window_start'] ?? null, 'window_end' => $gate->meta['window_end'] ?? null,
            ] : null,
            'wifi_card' => $wifi ? [
                'ssid' => $wifi->meta['ssid'] ?? null, 'status' => $wifi->status,
                'reveal_token' => null, 'expires_at' => $wifi->meta['expires_at'] ?? null,
            ] : null,
        ];
    }

    /**
     * Stayer's own session view of provisioning: includes the plaintext gate code
     * and WiFi reveal token from the encrypted stayer_secrets (the stayer already
     * holds them). Never used for owner/manager reads.
     */
    public function stayerProvisioning(Booking $booking): ?array
    {
        if ($booking->status !== 'checked_in') {
            return null;
        }

        $byKind = $booking->credentials()->get()->keyBy('kind');
        $secrets = $booking->stayer_secrets ?? [];
        $badge = $byKind->get('badge');
        $gate = $byKind->get('gate_code');
        $wifi = $byKind->get('wifi');
        $estate = Estate::find($booking->estate_id);

        return [
            'badge' => $badge ? [
                'type' => 'STAYER', 'name' => $booking->stayer_name,
                'unit_label' => $booking->unit?->label, 'estate' => $estate?->name,
                'verify_url' => $badge->meta['verify_url'] ?? null,
                'token' => $badge->meta['token'] ?? null,
                'expires_at' => $badge->meta['expires_at'] ?? null,
            ] : null,
            'gate_code' => $gate ? [
                'code' => $secrets['gate_code'] ?? null,
                'qr_token' => $secrets['gate_qr_token'] ?? null,
                'window_start' => $gate->meta['window_start'] ?? null,
                'window_end' => $gate->meta['window_end'] ?? null,
                'max_uses' => $gate->meta['max_uses'] ?? null,
            ] : null,
            'wifi_card' => $wifi ? [
                'ssid' => $wifi->meta['ssid'] ?? null,
                'reveal_token' => $secrets['wifi_reveal_token'] ?? null,
                'wifi_qr' => $wifi->meta['wifi_qr'] ?? null,
                'expires_at' => $wifi->meta['expires_at'] ?? null,
            ] : null,
            'welcome_pack' => $this->welcomePack($booking, $estate),
        ];
    }

    private function welcomePack(Booking $booking, ?Estate $estate): array
    {
        $settings = $estate?->settings ?? [];
        $accepted = $booking->houseRuleAcceptances()->exists();

        return [
            'checkin_instructions_html' => $settings['checkin_instructions_html']
                ?? '<p>Welcome. Use the gate code at the entrance and your badge at the lobby.</p>',
            'support_phone' => $settings['support_phone'] ?? '+2348090000000',
            'house_rules_ack_required' => ! $accepted,
            'amenities' => $settings['amenities'] ?? ['Pool', 'Gym'],
        ];
    }
}
