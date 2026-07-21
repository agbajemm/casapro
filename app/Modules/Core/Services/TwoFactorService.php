<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\UserTwoFactor;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * TOTP enrollment lifecycle (core.md 2.4, 3.12, SECURITY.md 4.2). Secret encrypted
 * at rest; recovery codes hashed (Argon2id) and shown once.
 */
class TwoFactorService
{
    public function __construct(
        private TotpService $totp,
        private PasswordHasher $hasher,
        private AuditWriter $audit,
    ) {}

    /**
     * @return array{secret:string, otpauth_uri:string, status:string}
     */
    public function enroll(User $user): array
    {
        $secret = $this->totp->generateSecret();

        UserTwoFactor::updateOrCreate(
            ['user_id' => $user->id],
            ['pending_secret' => $secret, 'confirmed_at' => null, 'secret' => null, 'recovery_codes' => null],
        );

        return [
            'secret' => $secret,
            'otpauth_uri' => $this->totp->otpauthUri($secret, $user->email),
            'status' => 'pending',
        ];
    }

    /**
     * @return array{totp_enabled:bool, recovery_codes:array<int,string>, confirmed_at:string}
     */
    public function confirm(User $user, string $code): array
    {
        $twoFactor = UserTwoFactor::where('user_id', $user->id)->first();

        if (! $twoFactor || ! $twoFactor->pending_secret) {
            throw ValidationException::withMessages(['code' => 'Start enrollment first.']);
        }

        if (! $this->totp->verify($twoFactor->pending_secret, $code)) {
            throw ValidationException::withMessages(['code' => 'That code is incorrect.']);
        }

        [$plain, $hashed] = $this->generateRecoveryCodes();

        $twoFactor->forceFill([
            'secret' => $twoFactor->pending_secret,
            'pending_secret' => null,
            'recovery_codes' => $hashed,
            'confirmed_at' => now(),
        ])->save();

        $this->audit->write('auth.2fa_enabled', actorId: $user->id, subjectType: 'user', subjectId: $user->id);

        return [
            'totp_enabled' => true,
            'recovery_codes' => $plain,
            'confirmed_at' => $twoFactor->confirmed_at->toIso8601String(),
        ];
    }

    public function disable(User $user): void
    {
        UserTwoFactor::where('user_id', $user->id)->update([
            'secret' => null, 'pending_secret' => null, 'recovery_codes' => null, 'confirmed_at' => null,
        ]);

        $this->audit->write('auth.2fa_disabled', actorId: $user->id, subjectType: 'user', subjectId: $user->id);
    }

    /**
     * @return array<int,string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $twoFactor = UserTwoFactor::where('user_id', $user->id)->firstOrFail();
        [$plain, $hashed] = $this->generateRecoveryCodes();
        $twoFactor->forceFill(['recovery_codes' => $hashed])->save();

        $this->audit->write('auth.2fa_recovery_regenerated', actorId: $user->id, subjectType: 'user', subjectId: $user->id);

        return $plain;
    }

    public function isEnabled(User $user): bool
    {
        return UserTwoFactor::where('user_id', $user->id)->whereNotNull('confirmed_at')->exists();
    }

    /**
     * @return array{0: array<int,string>, 1: array<int,string>}
     */
    private function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        $hashed = [];
        for ($i = 0; $i < $count; $i++) {
            $code = Str::lower(Str::random(4).'-'.Str::random(4));
            $plain[] = $code;
            $hashed[] = $this->hasher->make($code);
        }

        return [$plain, $hashed];
    }
}
