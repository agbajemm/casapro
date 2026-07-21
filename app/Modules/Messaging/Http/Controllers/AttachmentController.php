<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\MessageAttachment;
use App\Modules\Messaging\Policies\Concerns\ChecksChannelMembership;
use App\Modules\Messaging\Services\AttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Attachment reads are membership-checked at ISSUE time and served via a
 * short-TTL signed URL (A5, checklist 3). A user who has left the channel cannot
 * fetch its attachments: the issue endpoint 403s a non-member, and the signed
 * download re-checks membership.
 */
class AttachmentController extends ApiController
{
    use ChecksChannelMembership;

    public function __construct(private AttachmentService $attachments) {}

    /** GET /channels/{channel}/attachments/{attachment}: issue a signed URL. */
    public function url(Request $request, Channel $channel, MessageAttachment $attachment): JsonResponse
    {
        if (! $this->isMember($request->user(), $channel)) {
            abort(403, 'You are not a member of this channel.');
        }

        if ((int) $attachment->message?->channel_id !== (int) $channel->id) {
            abort(404, 'Attachment not found in this channel.');
        }

        return $this->data([
            'url' => $this->attachments->signedUrl($attachment),
            'expires_in' => AttachmentService::URL_TTL_MINUTES * 60,
        ]);
    }

    /** GET /messaging/attachments/{attachment}/download (signed + auth). */
    public function download(Request $request, MessageAttachment $attachment): Response
    {
        $channel = $attachment->message?->channel;

        if (! $channel || ! $this->isMember($request->user(), $channel)) {
            abort(403, 'You are not a member of this channel.');
        }

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('local')->download($attachment->path);
    }
}
