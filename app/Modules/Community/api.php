<?php

use App\Modules\Community\Http\Controllers\AnnouncementController;
use App\Modules\Community\Http\Controllers\BroadcastController;
use App\Modules\Community\Http\Controllers\DocumentController;
use App\Modules\Community\Http\Controllers\HandbookController;
use App\Modules\Community\Http\Controllers\MarketplaceController;
use App\Modules\Community\Http\Controllers\NotificationController;
use App\Modules\Community\Http\Controllers\PollController;
use App\Modules\Community\Http\Controllers\VoteController;
use App\Modules\Community\Support\ModuleBootstrap;
use App\Modules\Core\Http\Middleware\EnsureTokenAbilities;
use App\Modules\Core\Http\Middleware\RequireStepUp;
use Illuminate\Support\Facades\Route;

/*
 * M7 Community and Comms API (community.md). Every route names a Policy (enforced in
 * the controller) and rides throttle.default unless noted. Tenant routes carry the
 * standard stack: auth:sanctum + estate (ResolveEstate membership gate) +
 * EnsureTokenAbilities:full (restricted stayer tokens are rejected at 403 before any
 * Policy runs). Overrides: ai-draft uses throttle.ai, GET /documents/{id} uses
 * throttle.credential-reveal, and poll certify adds RequireStepUp.
 */
ModuleBootstrap::boot();

Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.default'])
    ->group(function () {

        // --- Broadcasts ---
        Route::get('/broadcasts', [BroadcastController::class, 'index']);
        Route::post('/broadcasts', [BroadcastController::class, 'store']);
        Route::post('/broadcasts/segment-preview', [BroadcastController::class, 'segmentPreview']);
        Route::post('/broadcasts/{id}/send', [BroadcastController::class, 'send']);

        // --- Announcements ---
        Route::get('/announcements', [AnnouncementController::class, 'index']);
        Route::get('/announcements/{id}', [AnnouncementController::class, 'show']);
        Route::post('/announcements', [AnnouncementController::class, 'store']);

        // --- Polls and AGM voting ---
        Route::get('/polls', [PollController::class, 'index']);
        Route::post('/polls', [PollController::class, 'store']);
        Route::get('/polls/{id}', [PollController::class, 'show']);
        Route::post('/polls/{id}/vote', [VoteController::class, 'cast']);
        Route::get('/polls/{id}/results', [PollController::class, 'results']);

        // --- Marketplace ---
        Route::get('/marketplace', [MarketplaceController::class, 'index']);
        Route::post('/marketplace', [MarketplaceController::class, 'store']);
        Route::get('/marketplace/{id}', [MarketplaceController::class, 'show']);
        Route::delete('/marketplace/{id}', [MarketplaceController::class, 'destroy']);
        Route::post('/marketplace/{id}/report', [MarketplaceController::class, 'report']);
        Route::post('/marketplace/{id}/moderate', [MarketplaceController::class, 'moderate']);

        // --- Documents ---
        Route::get('/documents', [DocumentController::class, 'index']);
        Route::post('/documents', [DocumentController::class, 'store']);
        Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);

        // --- Handbook ---
        Route::get('/handbook', [HandbookController::class, 'index']);
        Route::get('/handbook/{slug}', [HandbookController::class, 'show']);
        Route::put('/handbook/{slug}', [HandbookController::class, 'update']);

        // --- Notification center ---
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read', [NotificationController::class, 'read']);
    });

// AI-assist draft: tighter throttle.ai (degrades to 200 status: ai_disabled).
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.ai'])
    ->group(function () {
        Route::post('/broadcasts/ai-draft', [BroadcastController::class, 'aiDraft']);
    });

// Document detail returns a short-TTL signed URL; credential-reveal throttle (item 14).
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.credential-reveal'])
    ->group(function () {
        Route::get('/documents/{id}', [DocumentController::class, 'show']);
    });

// Poll certification: manager-only, step-up gated, audited (checklist item 12).
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'estate', EnsureTokenAbilities::class.':full', 'throttle:throttle.default', RequireStepUp::class])
    ->group(function () {
        Route::post('/polls/{id}/certify', [PollController::class, 'certify']);
    });

// Short-TTL signed document download (SECURITY.md 10). The signature is the
// authorization; bytes are delivered as an attachment with nosniff.
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'signed'])
    ->group(function () {
        Route::get('/community/documents/download', [DocumentController::class, 'download'])
            ->name('community.documents.download');
    });
