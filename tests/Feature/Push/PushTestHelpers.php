<?php

use App\Models\User;
use App\Modules\Core\Models\UserDevice;
use App\Modules\Push\Drivers\RecordingPushDriver;
use App\Support\Drivers\PushDriver;

/*
 * Shared helpers for the Push feature suite. require_once'd from each test file
 * (guarded so a single process loading every test file declares them once).
 */

if (! function_exists('pushRecordingDriver')) {
    /** Bind a RecordingPushDriver in place of the container PushDriver. */
    function pushRecordingDriver(): RecordingPushDriver
    {
        $driver = new RecordingPushDriver;
        app()->instance(PushDriver::class, $driver);

        return $driver;
    }
}

if (! function_exists('pushDevice')) {
    function pushDevice(User $user, string $token = 'tok-live-1', string $install = 'install-1'): UserDevice
    {
        return UserDevice::create([
            'user_id' => $user->id,
            'fcm_token' => $token,
            'device_install_id' => $install,
            'platform' => 'android',
            'model' => 'Pixel 7',
            'app_version' => '1.4.0',
            'last_seen_at' => now(),
        ]);
    }
}
