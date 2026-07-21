<?php

namespace App\Modules\Shortlet\Services;

use App\Modules\AI\Contracts\DocumentIntakeConsumer;
use App\Modules\Shortlet\Models\StayerProfile;

/**
 * B5's real implementation of the B6 DocumentIntakeConsumer seam (PLAYBOOK 7A.6).
 * The AI ID Intake vision automation prefills a stayer profile draft from an
 * uploaded document; the prefill is advisory and a manager remains the final
 * authority via the verify endpoint. Bound over B6's stub in the B5 bootstrap.
 */
class DocumentIntakeDrafter implements DocumentIntakeConsumer
{
    /**
     * @param  array{doc_type:string, extracted:array, confidence:float, image_ref:?string, booking_id?:int}  $draft
     * @return array{status:string, draft:array}
     */
    public function draftFromDocument(int $estateId, array $draft): array
    {
        $extracted = $draft['extracted'] ?? [];
        $bookingId = $draft['booking_id'] ?? ($extracted['booking_id'] ?? null);

        // Prefill the profile only when a booking is identified; never overwrite a
        // manager decision, and never auto-verify (confidence is advisory).
        if ($bookingId) {
            $profile = StayerProfile::firstOrCreate(
                ['estate_id' => $estateId, 'booking_id' => $bookingId],
                ['verification_state' => 'not_started'],
            );

            if ($profile->verification_state === 'not_started') {
                $profile->forceFill([
                    'id_type' => $extracted['id_type'] ?? $profile->id_type,
                    'id_number' => $extracted['id_number'] ?? $profile->id_number,
                ])->save();
            }
        }

        return [
            'status' => 'drafted',
            'draft' => [
                'doc_type' => $draft['doc_type'] ?? 'unknown',
                'confidence' => $draft['confidence'] ?? 0.0,
                'requires_manager_confirmation' => true,
            ],
        ];
    }
}
