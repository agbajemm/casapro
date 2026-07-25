<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\InvitationAccepted;
use App\Modules\Core\Models\KnownDevice;
use App\Modules\Core\Models\OtpCode;
use App\Modules\Core\Models\UserTwoFactor;
use App\Modules\Identity\Models\Invitation;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Core authentication (core.md 2.2, SECURITY.md Section 4). Argon2id hashing,
 * breach/weakness checks on set, exponential lockout, uniform enumeration-safe
 * responses, new-device notification, and ability-scoped token minting.
 */
class AuthService
{
    private const PRIVILEGED_ROLES = ['estate_admin', 'estate_manager', 'accountant', 'hq_admin'];

    public function __construct(
        private PasswordHasher $hasher,
        private Contracts\BreachChecker $breach,
        private NotificationWriter $notifications,
        private AuditWriter $audit,
    ) {}

    /** Validate a password on set: breach/weakness check (SEC-P2-09). */
    public function assertPasswordAcceptable(string $plain): void
    {
        if ($this->breach->isCompromised($plain)) {
            throw ValidationException::withMessages([
                'password' => 'This password is too weak or has appeared in a known breach.',
            ]);
        }
    }

    /**
     * Complete an invitation (POST /auth/register-invite). Consumes the single-use
     * token, creates/links the user, activates the occupancy, and fires
     * invitation.accepted.
     *
     * @return array{token:string, user:User}
     */
    public function registerFromInvite(string $rawToken, string $name, string $password, ?string $phone): array
    {
        $this->assertPasswordAcceptable($password);

        $hash = hash('sha256', $rawToken);
        $invitation = Invitation::withoutEstateScope()->where('token_hash', $hash)->first();

        if (! $invitation || ! $invitation->isRedeemable()) {
            throw ValidationException::withMessages(['token' => 'This invitation is invalid or has expired.']);
        }

        return DB::transaction(function () use ($invitation, $name, $password, $phone) {
            $user = User::firstOrNew(['email' => $invitation->email]);
            $user->name = $user->exists ? $user->name : $name;
            $user->phone = $phone ?? $user->phone;
            $user->password = $this->hasher->make($password);
            // Accepting an emailed invitation proves control of the address, so
            // the email is verified (web console requires a verified account).
            $user->email_verified_at ??= now();
            $user->save();

            // Link membership + occupancy in the estate.
            DB::table('estate_user')->updateOrInsert(
                ['estate_id' => $invitation->estate_id, 'user_id' => $user->id, 'role' => $invitation->role],
                ['status' => 'active', 'updated_at' => now(), 'created_at' => now()],
            );

            if ($invitation->occupancy_id) {
                UnitOccupancy::withoutEstateScope()
                    ->where('id', $invitation->occupancy_id)
                    ->update(['user_id' => $user->id, 'status' => 'active']);
            }

            $invitation->forceFill([
                'status' => 'accepted',
                'accepted_user_id' => $user->id,
                'accepted_at' => now(),
            ])->save();

            $this->audit->write(
                action: 'invitation.accepted',
                estateId: $invitation->estate_id,
                actorId: $user->id,
                subjectType: 'invitation',
                subjectId: $invitation->id,
                payload: ['role' => $invitation->role],
            );

            app(AutomationDispatcher::class)->dispatch(new InvitationAccepted($invitation->estate_id, [
                'invitation_id' => $invitation->id,
                'user_id' => $user->id,
            ]));

            $token = $user->createToken($name.' device', ['*'])->plainTextToken;

            return ['token' => $token, 'user' => $user];
        });
    }

    /**
     * Password login (POST /auth/login). Returns null on any failure so the
     * controller answers with a single uniform message (enumeration resistance).
     *
     * @return array{token:string, user:User}|null
     */
    public function login(string $email, string $password, string $deviceName, ?string $ip): ?array
    {
        $user = $this->attempt($email, $password);

        if (! $user) {
            return null;
        }

        $this->handleNewDevice($user, $deviceName, $ip);

        $token = $user->createToken($deviceName, ['*']);
        $token->accessToken->forceFill(['last_ip' => $ip])->save();

        return ['token' => $token->plainTextToken, 'user' => $user];
    }

    /**
     * Verify credentials with the shared account lockout and uniform-failure
     * semantics, returning the user or null. Used by both the API token login
     * and the web session login (routes.php) so both share one lockout ledger.
     */
    public function attempt(string $email, string $password): ?User
    {
        $emailKey = strtolower($email);
        $failKey = 'auth:fails:'.$emailKey;
        $lockKey = 'auth:lock:'.$emailKey;

        // A live lockout window refuses every attempt, even a correct password.
        if (Cache::get($lockKey)) {
            return null;
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! $this->hasher->check($password, $user->password)) {
            $fails = (int) Cache::get($failKey, 0) + 1;
            Cache::put($failKey, $fails, now()->addHour());

            // From the 5th consecutive failure, arm an exponential backoff window
            // (1s, 2s, 4s, ... capped at 5 minutes) that blocks the next attempt.
            if ($fails >= 5) {
                Cache::put($lockKey, true, max(1, min(2 ** ($fails - 5), 300)));
            }

            return null;
        }

        Cache::forget($failKey);
        Cache::forget($lockKey);

        return $user;
    }

    /** True when the account must use TOTP (privileged role) per SECURITY.md 4.2. */
    public function totpRequired(User $user): bool
    {
        return DB::table('estate_user')
            ->where('user_id', $user->id)
            ->whereIn('role', self::PRIVILEGED_ROLES)
            ->exists()
            || DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_has_roles.model_id', $user->id)
                ->where('roles.name', 'hq_admin')
                ->exists();
    }

    /** Create and store a hashed single-use email OTP (stayer flow). */
    public function issueOtp(string $email): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'email' => $email,
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addMinutes(10),
        ]);

        // Delivery is via the notification stack; a real user row may not exist.
        if ($user = User::where('email', $email)->first()) {
            $this->notifications->push($user, 'access', 'Your CasaPro sign-in code', 'Code: '.$code, email: true);
        }

        return $code;
    }

    /**
     * Verify an email OTP and mint a restricted stayer token scoped to the
     * booking occupancy (CONVENTIONS.md stayer token abilities).
     *
     * @return array{token:string, user:User}|null
     */
    public function verifyOtp(string $email, string $code, string $deviceName): ?array
    {
        $otp = OtpCode::where('email', $email)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (! $otp) {
            return null;
        }

        if ($otp->attempts >= 5) {
            $otp->forceFill(['consumed_at' => now()])->save();

            return null;
        }

        if (! hash_equals($otp->code_hash, hash('sha256', $code))) {
            $otp->increment('attempts');

            return null;
        }

        $otp->forceFill(['consumed_at' => now()])->save();

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => Str::before($email, '@'), 'password' => $this->hasher->make(Str::random(40))],
        );

        // Restricted abilities: stay:{occupancy_id}, me:badge, me:wifi.
        $stayOccupancy = UnitOccupancy::withoutEstateScope()
            ->where('user_id', $user->id)
            ->where('role', 'shortlet_guest')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $abilities = $stayOccupancy
            ? ['stay:'.$stayOccupancy->id, 'me:badge', 'me:wifi']
            : ['me:badge', 'me:wifi'];

        $this->handleNewDevice($user, $deviceName, request()->ip());

        $token = $user->createToken($deviceName, $abilities);
        if ($stayOccupancy) {
            $token->accessToken->forceFill(['acting_estate_id' => $stayOccupancy->estate_id])->save();
        }

        return ['token' => $token->plainTextToken, 'user' => $user];
    }

    /** Arm the 5-minute step-up window on the acting token (SECURITY.md 3). */
    public function stepUp(User $user, string $method, string $code): bool
    {
        $ok = match ($method) {
            'password' => $this->hasher->check($code, $user->password),
            'totp' => $this->verifyTotp($user, $code),
            default => false,
        };

        if (! $ok) {
            return false;
        }

        $token = $user->currentAccessToken();
        $token->forceFill(['stepped_up_until' => now()->addMinutes(5)])->save();

        return true;
    }

    public function verifyTotp(User $user, string $code): bool
    {
        $twoFactor = UserTwoFactor::where('user_id', $user->id)->first();

        if (! $twoFactor || ! $twoFactor->isConfirmed()) {
            return false;
        }

        // Recovery code path.
        foreach ($twoFactor->recovery_codes ?? [] as $i => $hashed) {
            if ($this->hasher->check($code, $hashed)) {
                $codes = $twoFactor->recovery_codes;
                unset($codes[$i]);
                $twoFactor->forceFill(['recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return app(TotpService::class)->verify($twoFactor->secret, $code);
    }

    private function handleNewDevice(User $user, string $deviceName, ?string $ip): void
    {
        $fingerprint = hash('sha256', $deviceName.'|'.($ip ?? ''));
        $known = KnownDevice::where('user_id', $user->id)->where('fingerprint', $fingerprint)->first();

        if ($known) {
            $known->forceFill(['last_seen_at' => now()])->save();

            return;
        }

        KnownDevice::create([
            'user_id' => $user->id,
            'fingerprint' => $fingerprint,
            'device_name' => $deviceName,
            'ip' => $ip,
            'last_seen_at' => now(),
        ]);

        // First device ever is not "new" for notification purposes.
        if (KnownDevice::where('user_id', $user->id)->count() > 1) {
            $this->notifications->push(
                $user,
                'security',
                'New sign-in detected',
                "A new sign-in from {$deviceName} was recorded. If this was not you, review your sessions.",
                'casapro://me/sessions',
                email: true,
            );
        }
    }
}
