<?php

use App\Modules\Diaspora\Models\OwnerSnapshot;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

require_once __DIR__.'/../b5_helpers.php';

/*
 * media.download: short-TTL signed private-disk streaming, re-checked against the
 * owning model's Policy so a leaked link cannot cross ownership (SECURITY.md 10).
 */

beforeEach(function () {
    Storage::fake('local');
    $this->estate = b2_estate('b5-media-estate');
    $this->unit = b2_unit($this->estate, '3A', 95);
    b2_bind_tenant($this->estate);
    $this->owner = b5_owner($this->estate, $this->unit);

    $this->path = 'estates/'.$this->estate->id.'/snapshot/'.Str::random(8).'.jpg';
    Storage::disk('local')->put($this->path, 'JPEGBYTES');

    OwnerSnapshot::withoutEstateScope()->create([
        'estate_id' => $this->estate->id,
        'unit_id' => $this->unit->id,
        'slot' => 'living_room',
        'path' => $this->path,
        'source' => 'upload',
        'captured_at' => now(),
    ]);
});

function signedMediaUrl(string $path): string
{
    return URL::temporarySignedRoute('media.download', now()->addMinutes(5), ['path' => $path], absolute: false);
}

it('streams the owner snapshot to the owning owner over a signed URL', function () {
    $this->actingAs($this->owner)
        ->get(signedMediaUrl($this->path))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('403s a valid signed link presented by a non-owner (leaked-link abuse)', function () {
    $stranger = b2_member($this->estate, 'resident');

    $this->actingAs($stranger)
        ->get(signedMediaUrl($this->path))
        ->assertForbidden();
});

it('403s an unsigned or tampered media link', function () {
    // A relative link without a valid signature is rejected by the signed middleware.
    $this->actingAs($this->owner)
        ->get('/media/download?path='.urlencode($this->path))
        ->assertForbidden();
});
