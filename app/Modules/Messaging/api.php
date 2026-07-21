<?php

use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Messaging\Http\Controllers\AttachmentController;
use App\Modules\Messaging\Http\Controllers\CatchUpController;
use App\Modules\Messaging\Http\Controllers\ChannelController;
use App\Modules\Messaging\Http\Controllers\MembershipController;
use App\Modules\Messaging\Http\Controllers\MessageController;
use App\Modules\Messaging\Http\Controllers\ModerationController;
use App\Modules\Messaging\Http\Controllers\NotificationPreferenceController;
use App\Modules\Messaging\Http\Controllers\ReactionController;
use App\Modules\Messaging\Http\Controllers\ReportController;
use App\Modules\Messaging\Providers\MessagingServiceProvider;
use Illuminate\Support\Facades\Route;

/*
 * M14 Community Messaging API (messaging.md). Loaded by ModuleServiceProvider.
 * Registering the module provider here keeps bootstrap/providers orchestrator
 * owned. Channel membership is the object-level boundary; a non-member 403s on
 * every read, send, react, and attachment URL. Stayer tokens are rejected at the
 * EnsureTokenAbilities:full boundary (residents-only surface, A2).
 */

app()->register(MessagingServiceProvider::class);

$full = EnsureTokenAbilities::class.':full';

// --- Standard reads/writes (throttle.default) -------------------------------
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', $full, 'throttle:throttle.default'])->group(function () {
    Route::get('/channels', [ChannelController::class, 'index']);
    Route::post('/channels', [ChannelController::class, 'store']);
    Route::get('/channels/{channel}', [ChannelController::class, 'show']);
    Route::post('/channels/{channel}/read', [ChannelController::class, 'read']);
    Route::post('/channels/{channel}/mute', [ChannelController::class, 'mute']);

    // Member management (admin) + mention autocomplete (co-members only).
    Route::post('/channels/{channel}/members', [MembershipController::class, 'store']);
    Route::delete('/channels/{channel}/members/{userId}', [MembershipController::class, 'destroy']);
    Route::patch('/channels/{channel}/members/{userId}', [MembershipController::class, 'update']);
    Route::get('/channels/{channel}/members', [MembershipController::class, 'search']);

    Route::get('/channels/{channel}/messages', [MessageController::class, 'index']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
    Route::post('/messages/{message}/report', [ReportController::class, 'store']);

    // Short-TTL signed attachment URL (membership-checked at issue).
    Route::get('/channels/{channel}/attachments/{attachment}', [AttachmentController::class, 'url']);

    // Channel-scoped notification preferences (base matrix owned by core.md).
    Route::get('/me/notification-preferences/channels', [NotificationPreferenceController::class, 'index']);
    Route::put('/me/notification-preferences/channels', [NotificationPreferenceController::class, 'update']);

    // Console moderation surface.
    Route::get('/moderation/reports', [ModerationController::class, 'reports']);
    Route::post('/moderation/reports/{report}/resolve', [ModerationController::class, 'resolveReport']);
    Route::post('/messages/{message}/pin', [ModerationController::class, 'pin']);
    Route::patch('/channels/{channel}/slow-mode', [ModerationController::class, 'slowMode']);
});

// --- Sends + edits + reactions (throttle.messaging-send) --------------------
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', $full, 'throttle:throttle.messaging-send'])->group(function () {
    Route::post('/channels/{channel}/messages', [MessageController::class, 'store']);
    Route::patch('/messages/{message}', [MessageController::class, 'update']);
    Route::post('/messages/{message}/reactions', [ReactionController::class, 'store']);
    Route::delete('/messages/{message}/reactions', [ReactionController::class, 'destroy']);
});

// --- Catch me up (throttle.ai, degradable) ----------------------------------
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', $full, 'throttle:throttle.ai'])->group(function () {
    Route::post('/channels/{channel}/catch-up', [CatchUpController::class, 'store']);
});

// --- Signed attachment download (short-TTL, membership re-checked) ----------
Route::prefix('api/v1')->middleware(['auth:sanctum', 'estate', 'signed', 'throttle:throttle.default'])->group(function () {
    Route::get('/messaging/attachments/{attachment}/download', [AttachmentController::class, 'download'])
        ->name('messaging.attachments.download');
});
