<?php

namespace App\Modules\AI\Contracts;

/**
 * Vision consumer seam (PLAYBOOK 7A.6). B5 turns Document Intake extractions into
 * a prefilled occupancy/rent-schedule draft behind an approval gate.
 */
interface DocumentIntakeConsumer
{
    /** @param array{doc_type:string, extracted:array, confidence:float, image_ref:?string} $draft */
    public function draftFromDocument(int $estateId, array $draft): array;
}
