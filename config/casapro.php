<?php

/*
 * Platform-level flags and settings (orchestrator-owned).
 */

return [

    // Subdomain tenancy base domain (production). In dev, /e/{slug} paths are used.
    'tenant_base_domain' => env('TENANT_BASE_DOMAIN'),

    // CSP allowlist hosts (SecurityHeaders middleware).
    'media_cdn_host' => env('MEDIA_CDN_HOST'),
    'reverb_host' => env('REVERB_HOST'),

    'features' => [
        'realtime' => [
            'enabled' => env('REALTIME_ENABLED', false),
        ],
        'payments' => [
            'driver' => env('PAYMENT_DRIVER', 'fake'),
        ],
        'push' => [
            'driver' => env('PUSH_DRIVER', 'fake'),
        ],
        'messaging' => [
            'driver' => env('MESSAGE_CHANNEL_DRIVER', 'fake'),
        ],
        'vending' => [
            'driver' => env('VENDING_DRIVER', 'fake'),
        ],
        'identity' => [
            'driver' => env('IDENTITY_DRIVER', 'fake'),
        ],
        'antivirus' => [
            'enabled' => env('ANTIVIRUS_ENABLED', false),
        ],
        'badge' => [
            'rotation_enabled' => env('BADGE_ROTATION_ENABLED', true),
        ],
        'wifi' => [
            'rotation_reminders_enabled' => env('WIFI_ROTATION_REMINDERS_ENABLED', true),
        ],
        'locker' => [
            'driver' => env('LOCKER_DRIVER'),
        ],
        'deliveries' => [
            'custody_sweep_enabled' => env('DELIVERIES_CUSTODY_SWEEP_ENABLED', true),
            'pii_purge_enabled' => env('DELIVERIES_PII_PURGE_ENABLED', true),
        ],
    ],

    // Polling fallback interval (seconds) when realtime is disabled.
    'notifications_poll_seconds' => 30,
];
