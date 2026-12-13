<?php

namespace App\Modules\Core\Services;

use Illuminate\Support\Facades\Hash;

/**
 * Argon2id password hashing (SECURITY.md Section 4.1). Delegates make() to the
 * framework argon2id driver (the Core module boot pins the default driver and
 * cost params) so the User model's `hashed` cast and this service agree on the
 * configuration. check() uses password_verify so it transparently handles both
 * Argon2id and any legacy bcrypt hash.
 *
 * config/hashing.php does not pin argon2id yet; this service and the module boot
 * are self-sufficient without it.
 */
class PasswordHasher
{
    public function make(string $plain): string
    {
        return Hash::driver('argon2id')->make($plain);
    }

    public function check(string $plain, ?string $hash): bool
    {
        if (! $hash) {
            return false;
        }

        return password_verify($plain, $hash);
    }
}
