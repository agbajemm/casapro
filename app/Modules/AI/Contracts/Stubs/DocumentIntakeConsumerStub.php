<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Modules\AI\Contracts\DocumentIntakeConsumer;

/** Stub until B5 document intake consumer lands (filed in REQUESTS.md). */
class DocumentIntakeConsumerStub implements DocumentIntakeConsumer
{
    public function draftFromDocument(int $estateId, array $draft): array
    {
        return ['status' => 'draft', 'accepted' => false];
    }
}
