<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\UploadToken;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Two-step upload primitive (core.md 3.11, SECURITY.md Section 10). Step 1 issues
 * a single-use, user-bound, scope-bound token with a 15-minute expiry and the
 * per-scope size cap. The binary write and re-encode happen when the token is
 * consumed by a module mutation, which must re-check scope.
 */
class UploadService
{
    /** Per-scope allowlist: max bytes and accepted mime prefixes. */
    private const SCOPES = [
        'avatar' => ['max' => 8_388_608, 'mimes' => ['image/']],
        'badge' => ['max' => 8_388_608, 'mimes' => ['image/']],
        'estate_logo' => ['max' => 8_388_608, 'mimes' => ['image/']],
        'inspection' => ['max' => 8_388_608, 'mimes' => ['image/']],
        'document' => ['max' => 20_971_520, 'mimes' => ['application/pdf']],
        'gate' => ['max' => 8_388_608, 'mimes' => ['image/']],
        'csv' => ['max' => 10_485_760, 'mimes' => ['text/csv', 'text/plain']],
        'move_flow' => ['max' => 8_388_608, 'mimes' => ['image/']],
    ];

    public function __construct(private TenantContext $tenant) {}

    /**
     * @return array{upload_token:string, expires_at:string, max_bytes:int}
     */
    public function issue(User $user, string $scope, string $filename, string $mime, int $size): array
    {
        if (! isset(self::SCOPES[$scope])) {
            throw ValidationException::withMessages(['scope' => 'Unknown upload scope.']);
        }

        $rules = self::SCOPES[$scope];

        if ($size > $rules['max']) {
            throw ValidationException::withMessages(['size' => 'File exceeds the size cap for this scope.']);
        }

        if (! $this->mimeAllowed($mime, $rules['mimes'])) {
            throw ValidationException::withMessages(['mime' => 'This file type is not permitted for this scope.']);
        }

        // Per-user rate ceiling to bound storage-exhaustion abuse (SECURITY.md 10).
        $recent = UploadToken::where('user_id', $user->id)
            ->where('created_at', '>', now()->subMinute())
            ->count();
        if ($recent >= 30) {
            abort(429, 'Too many uploads. Try again shortly.');
        }

        $token = UploadToken::create([
            'token' => 'upl_'.Str::random(48),
            'user_id' => $user->id,
            'estate_id' => $this->tenant->id(),
            'scope' => $scope,
            'claimed_mime' => $mime,
            'max_bytes' => $rules['max'],
            'expires_at' => now()->addMinutes(15),
        ]);

        return [
            'upload_token' => $token->token,
            'expires_at' => $token->expires_at->toIso8601String(),
            'max_bytes' => $token->max_bytes,
        ];
    }

    /**
     * Resolve and validate a token for a consuming mutation. Rejects a scope
     * mismatch (SEC-P2-13), expiry, and reuse. Marks the token consumed.
     */
    public function consume(User $user, string $token, string $scope): UploadToken
    {
        $row = UploadToken::where('token', $token)->where('user_id', $user->id)->first();

        if (! $row || ! $row->isUsable($scope)) {
            throw ValidationException::withMessages(['upload_token' => 'Invalid, expired, or wrong-scope upload token.']);
        }

        $row->forceFill(['consumed_at' => now()])->save();

        return $row;
    }

    private function mimeAllowed(string $mime, array $allowed): bool
    {
        foreach ($allowed as $prefix) {
            if (str_starts_with($mime, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
