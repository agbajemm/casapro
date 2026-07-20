<?php

/*
 * CasaPro Intelligence configuration (PLAYBOOK Sections 7 and 7B).
 * Parameters verified against the Anthropic API reference on 2026-07-20;
 * drift notes live in docs/DECISIONS.md. Only app/Modules/AI reads this file.
 */

return [

    'key' => env('ANTHROPIC_API_KEY'),

    'endpoint' => 'https://api.anthropic.com/v1/messages',
    'batch_endpoint' => 'https://api.anthropic.com/v1/messages/batches',
    'count_tokens_endpoint' => 'https://api.anthropic.com/v1/messages/count_tokens',
    'version_header' => '2023-06-01',

    'models' => [
        'fast' => env('AI_MODEL_FAST', 'claude-haiku-4-5'),
        'core' => env('AI_MODEL_CORE', 'claude-sonnet-4-6'),
        'deep' => env('AI_MODEL_DEEP', 'claude-opus-4-8'),
    ],

    // Surface -> model tier routing (7B.3: smallest that passes wins).
    'surfaces' => [
        'concierge' => ['tier' => 'core', 'max_tokens' => 1024, 'interactive' => true],
        'manager_copilot' => ['tier' => 'deep', 'max_tokens' => 4096, 'interactive' => true],
        'tour_concierge' => ['tier' => 'core', 'max_tokens' => 1024, 'interactive' => true],
        'collections' => ['tier' => 'core', 'max_tokens' => 1024, 'interactive' => false],
        'triage' => ['tier' => 'fast', 'max_tokens' => 512, 'interactive' => false],
        'broadcast_composer' => ['tier' => 'core', 'max_tokens' => 2048, 'interactive' => true],
        'budget_copilot' => ['tier' => 'deep', 'max_tokens' => 8192, 'interactive' => false],
        'inspection_comparator' => ['tier' => 'core', 'max_tokens' => 4096, 'interactive' => false],
        'anomaly_sentinel' => ['tier' => 'fast', 'max_tokens' => 2048, 'interactive' => false],
        'owner_report' => ['tier' => 'deep', 'max_tokens' => 8192, 'interactive' => false],
        'meter_snap' => ['tier' => 'fast', 'max_tokens' => 256, 'interactive' => false],
        'plate_glance' => ['tier' => 'fast', 'max_tokens' => 256, 'interactive' => false],
        'id_intake' => ['tier' => 'fast', 'max_tokens' => 512, 'interactive' => false],
        'expense_snap' => ['tier' => 'fast', 'max_tokens' => 1024, 'interactive' => false],
        'document_intake' => ['tier' => 'core', 'max_tokens' => 2048, 'interactive' => false],
    ],

    // Prompt caching (7B.1). Verified: max 4 breakpoints per request; default
    // ephemeral TTL 5 minutes (1.25x write); 1-hour TTL (2x write) reserved for
    // low-frequency heavy surfaces. Minimum cacheable prefix is model dependent
    // (about 2048 tokens on the core tier, 4096 on deep/fast tiers); shorter
    // prefixes silently do not cache.
    'cache' => [
        'max_breakpoints' => 4,
        'long_ttl_surfaces' => ['budget_copilot', 'owner_report'],
        'long_ttl' => '1h',
    ],

    // Batches (7B.2). Verified: 50 percent price, poll until processing_status
    // "ended", results keyed by custom_id and may arrive in any order.
    'batch' => [
        'enabled' => true,
        'poll_seconds' => 60,
        'max_requests' => 100000,
    ],

    // Vision economy (7B.5). 1568px long-edge cap for the fast/core tiers;
    // token-count preflight for oversized payloads.
    'images' => [
        'max_long_edge' => 1568,
        'jpeg_quality' => 80,
        'preflight_threshold_bytes' => 2 * 1024 * 1024,
    ],

    'limits' => [
        'timeout' => 60,
        'stream_timeout' => 300,
        'max_retries' => 3,
        'max_tool_rounds' => 6,
        'conversation_verbatim_turns' => 8,
    ],

    // Budgets and degradation ladder (7B.7), enforced by AiGate.
    'budgets' => [
        'default_daily_tokens' => (int) env('AI_DAILY_TOKEN_BUDGET', 2000000),
        'warn_ratio' => 0.8,
    ],
];
