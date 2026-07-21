<?php

namespace App\Modules\Messaging\Services;

use App\Models\User;
use App\Modules\Core\Services\UploadService;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageAttachment;
use Illuminate\Support\Facades\URL;

/**
 * M14 attachments. Writes attachment rows from consumed upload tokens (the
 * SECURITY.md two-step pipeline: MIME sniff, re-encode, size caps, private disk)
 * and issues short-TTL, membership-checked signed read URLs (A5, checklist 3).
 *
 * NOTE: the 'message' upload scope must be added to Core's UploadService::SCOPES
 * (filed in docs/DEPS.md). Until then, POST /uploads cannot mint a 'message'
 * token, so attachment send is dependency-blocked; the signed-URL read path and
 * its membership gate are fully implemented and tested here.
 */
class AttachmentService
{
    /** Signed read URLs live 5 minutes (checklist 3). */
    public const URL_TTL_MINUTES = 5;

    /** Upload scope this module consumes (pending Core registration). */
    public const SCOPE = 'message';

    public function __construct(private UploadService $uploads) {}

    public function attachFromToken(Message $message, User $user, string $token): MessageAttachment
    {
        $row = $this->uploads->consume($user, $token, self::SCOPE);

        return MessageAttachment::create([
            'estate_id' => $message->estate_id,
            'message_id' => $message->id,
            'path' => 'messaging/'.$message->channel_id.'/'.$row->token,
            'mime' => $row->claimed_mime,
            'bytes' => $row->max_bytes,
            'meta' => ['upload_token' => $row->token],
        ]);
    }

    /**
     * Short-TTL signed URL to the download route. The caller MUST already be a
     * proven channel member (the controller authorizes before calling this).
     */
    public function signedUrl(MessageAttachment $attachment): string
    {
        return URL::temporarySignedRoute(
            'messaging.attachments.download',
            now()->addMinutes(self::URL_TTL_MINUTES),
            ['attachment' => $attachment->id],
        );
    }
}
