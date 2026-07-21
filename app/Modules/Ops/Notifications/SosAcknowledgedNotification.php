<?php

namespace App\Modules\Ops\Notifications;

/**
 * The person who raised an SOS is told security is responding (ops.md, push.md
 * urgent set). Redaction-safe: no location or responder identity in the copy.
 */
class SosAcknowledgedNotification extends OpsNotification
{
    public function __construct(
        int $estateId,
        public readonly int $sosId,
    ) {
        parent::__construct($estateId);
    }

    public function title(): string
    {
        return 'Help is on the way';
    }

    public function body(): ?string
    {
        return 'Security has acknowledged your alert and is responding.';
    }

    public function deepLink(): string
    {
        return '/ops/sos/'.$this->sosId;
    }

    /** SOS acknowledgment is in the push urgent set: bypasses quiet hours. */
    public function emailsImmediately(): bool
    {
        return true;
    }

    protected function collapseKey(): string
    {
        return 'sos-'.$this->sosId;
    }
}
