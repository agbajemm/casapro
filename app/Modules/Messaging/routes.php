<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * M14 web pages (Inertia). Loaded by ModuleServiceProvider under the web group.
 * Access control and data load happen through the tenant-scoped /api/v1 messaging
 * endpoints; these routes only mount the React screens.
 */

Route::middleware(['web', 'auth'])->group(function () {
    // Resident chat.
    Route::get('/messaging', fn () => Inertia::render('Messaging/Index'))->name('messaging.index');
    Route::get('/messaging/channels/{channel}', fn (string $channel) => Inertia::render('Messaging/Channel', [
        'channelId' => (int) $channel,
    ]))->name('messaging.channel');

    // Console moderation variant.
    Route::get('/console/messaging', fn () => Inertia::render('Messaging/Moderation'))->name('messaging.moderation');
});
