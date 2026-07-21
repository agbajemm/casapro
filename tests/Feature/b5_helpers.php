<?php

/*
 * Shared helpers for the B5 (Shortlet, Deposits, Tours, Diaspora) test suites.
 * Reuses the B2 estate/unit/member/token/header helpers and adds B5 specifics
 * (stayer OTP tokens, upload tokens, listings, bookings). Guarded by
 * function_exists so multiple test files can require_once this safely.
 */

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\UploadToken;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Models\ShortletListing;

require_once __DIR__.'/b2_helpers.php';

if (! function_exists('b5_owner')) {
    /** A member who holds an active OWNER occupancy on a unit (diaspora/shortlet owner). */
    function b5_owner(Estate $estate, Unit $unit, string $role = 'resident'): User
    {
        $user = User::create([
            'name' => 'Owner '.substr(md5(uniqid('', true)), 0, 5),
            'email' => 'owner-'.uniqid('', true).'@b5.test',
            'password' => 'secretpass123',
        ]);
        $estate->members()->attach($user->id, ['role' => $role, 'status' => 'active']);
        UnitOccupancy::withoutEstateScope()->create([
            'estate_id' => $estate->id, 'unit_id' => $unit->id, 'user_id' => $user->id,
            'role' => 'owner', 'status' => 'active', 'starts_at' => now()->subMonths(6),
        ]);

        return $user;
    }
}

if (! function_exists('b5_upload_token')) {
    /** Create a usable, private-disk-backed upload token for a consuming mutation. */
    function b5_upload_token(User $user, Estate $estate, string $scope = 'badge'): string
    {
        $token = 'upl_'.\Illuminate\Support\Str::random(48);
        UploadToken::create([
            'token' => $token,
            'user_id' => $user->id,
            'estate_id' => $estate->id,
            'scope' => $scope,
            'claimed_mime' => 'image/jpeg',
            'max_bytes' => 8_388_608,
            'stored_path' => 'estates/'.$estate->id.'/'.$scope.'/'.\Illuminate\Support\Str::random(10).'.jpg',
            'expires_at' => now()->addMinutes(15),
        ]);

        return $token;
    }
}

if (! function_exists('b5_stayer_token')) {
    /**
     * Mint a restricted stayer OTP token: abilities stay:{occupancy_id},
     * me:badge, me:wifi only (CONVENTIONS.md stayer token scoping).
     */
    function b5_stayer_token(User $stayer, int $occupancyId): string
    {
        app('auth')->forgetGuards();

        return $stayer->createToken('stayer-otp', [
            'stay:'.$occupancyId, 'me:badge', 'me:wifi',
        ])->plainTextToken;
    }
}

if (! function_exists('b5_listing')) {
    /** An approved shortlet listing on a unit. */
    function b5_listing(Estate $estate, Unit $unit, string $status = 'approved'): ShortletListing
    {
        return ShortletListing::withoutEstateScope()->create([
            'estate_id' => $estate->id,
            'unit_id' => $unit->id,
            'title' => 'Test serviced apartment',
            'base_rate_kobo' => 9_500_000,
            'min_nights' => 2,
            'house_rules' => 'No parties.',
            'status' => $status,
            'approved_at' => $status === 'approved' ? now() : null,
        ]);
    }
}
