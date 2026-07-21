<?php

/*
 * Orchestrator-owned (SECURITY.md 4.1, B1 request): Argon2id is the platform
 * hash. Overrides the framework bcrypt default; merged key-by-key with the
 * framework base config.
 */

return [

    'driver' => 'argon2id',

    'argon' => [
        'memory' => 65536,
        'threads' => 1,
        'time' => 4,
        'verify' => true,
    ],

];
