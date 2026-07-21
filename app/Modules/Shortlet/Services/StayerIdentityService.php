<?php

namespace App\Modules\Shortlet\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Core\Services\UploadService;
use App\Modules\Shortlet\Events\ShortletIdentitySubmitted;
use App\Modules\Shortlet\Events\ShortletVerificationUpdated;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\StayerProfile;
use App\Support\Drivers\IdentityDriver;
use Illuminate\Support\Facades\DB;

/**
 * Stayer identity capture via the IdentityDriver seam (shortlet.md M10). ID media
 * lands on a private disk through the two-step upload pipeline; id_number is an
 * encrypted cast; a manager is the final authority over the driver decision.
 */
class StayerIdentityService
{
    /** Upload scope for stayer ID + selfie images (private disk, re-encoded). */
    private const MEDIA_SCOPE = 'badge';

    public function __construct(
        private UploadService $uploads,
        private IdentityDriver $driver,
        private AuditWriter $audit,
        private AutomationDispatcher $dispatcher,
    ) {}

    /**
     * @param  array{id_document_upload_token:string, selfie_upload_token:string, id_type?:string, id_number?:string}  $data
     */
    public function submit(Booking $booking, User $stayer, array $data): StayerProfile
    {
        return DB::transaction(function () use ($booking, $stayer, $data) {
            $idMedia = $this->uploads->consume($stayer, $data['id_document_upload_token'], self::MEDIA_SCOPE);
            $selfieMedia = $this->uploads->consume($stayer, $data['selfie_upload_token'], self::MEDIA_SCOPE);

            $result = $this->driver->verify(
                ['path' => $idMedia->stored_path, 'type' => $data['id_type'] ?? null],
                ['path' => $selfieMedia->stored_path],
                ['name' => $booking->stayer_name],
            );

            $state = in_array($result['status'] ?? 'pending', ['verified', 'pending', 'rejected'], true)
                ? $result['status'] : 'pending';

            $profile = StayerProfile::updateOrCreate(
                ['estate_id' => $booking->estate_id, 'booking_id' => $booking->id],
                [
                    'id_type' => $data['id_type'] ?? null,
                    'id_number' => $data['id_number'] ?? null,
                    'id_media_path' => $idMedia->stored_path,
                    'selfie_media_path' => $selfieMedia->stored_path,
                    'verification_state' => $state,
                    'driver' => 'IdentityDriver',
                    'driver_reference' => $result['reference'] ?? null,
                    'media_purge_after' => in_array($state, ['verified', 'rejected'], true) ? now()->addDays(90) : null,
                ],
            );

            $booking->forceFill(['verification_state' => $state])->save();

            $this->audit->write(
                action: 'shortlet.identity_submitted',
                estateId: $booking->estate_id,
                actorId: $stayer->id,
                subjectType: Booking::class,
                subjectId: $booking->id,
                payload: ['verification_state' => $state, 'driver_reference' => $result['reference'] ?? null],
            );

            $this->dispatcher->dispatch(new ShortletIdentitySubmitted($booking->estate_id, [
                'booking_id' => $booking->id, 'verification_state' => $state,
            ]));

            return $profile;
        });
    }

    /** Manager override of the verification decision (final authority). */
    public function setVerification(Booking $booking, User $manager, string $state): StayerProfile
    {
        $profile = StayerProfile::firstOrCreate(
            ['estate_id' => $booking->estate_id, 'booking_id' => $booking->id],
            ['verification_state' => 'not_started'],
        );

        $profile->forceFill([
            'verification_state' => $state,
            'verified_by' => $manager->id,
            'verified_at' => now(),
            'media_purge_after' => in_array($state, ['verified', 'rejected'], true) ? now()->addDays(90) : $profile->media_purge_after,
        ])->save();

        $booking->forceFill(['verification_state' => $state])->save();

        $this->audit->write(
            action: 'shortlet.verification_updated',
            estateId: $booking->estate_id,
            actorId: $manager->id,
            subjectType: Booking::class,
            subjectId: $booking->id,
            payload: ['verification_state' => $state],
        );

        $this->dispatcher->dispatch(new ShortletVerificationUpdated($booking->estate_id, [
            'booking_id' => $booking->id, 'verification_state' => $state,
        ]));

        return $profile;
    }
}
