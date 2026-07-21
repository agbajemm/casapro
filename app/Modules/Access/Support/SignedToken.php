<?php

namespace App\Modules\Access\Support;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

/**
 * HMAC-signed opaque tokens (SECURITY.md 5): the QR/gate token is never stored
 * plaintext. issue() returns a token carrying a random id plus an HMAC signature
 * over that id keyed by APP_KEY; the stored form is a SHA-256 lookup hash. verify()
 * re-derives the signature and constant-time compares, so a forged token whose
 * lookup hash is not present, or whose signature does not check out, fails.
 */
class SignedToken
{
    public static function issue(string $prefix): array
    {
        $id = Str::random(32);
        $sig = self::sign($id);
        $token = $prefix.'_'.$id.'.'.$sig;

        return ['token' => $token, 'hash' => self::hash($token)];
    }

    /** Constant-time signature check on the token's own material. */
    public static function isWellFormed(string $token): bool
    {
        $body = self::stripPrefix($token);
        if (! str_contains($body, '.')) {
            return false;
        }

        [$id, $sig] = explode('.', $body, 2);

        return hash_equals(self::sign($id), $sig);
    }

    /** Lookup hash stored in the DB and matched at verify time. */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function stripPrefix(string $token): string
    {
        $pos = strpos($token, '_');

        return $pos === false ? $token : substr($token, $pos + 1);
    }

    private static function sign(string $id): string
    {
        return substr(hash_hmac('sha256', $id, self::key()), 0, 32);
    }

    private static function key(): string
    {
        $key = (string) Config::get('app.key');

        return str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;
    }
}
