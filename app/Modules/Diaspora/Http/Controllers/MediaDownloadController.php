<?php

namespace App\Modules\Diaspora\Http\Controllers;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Deposits\Models\InspectionPhoto;
use App\Modules\Deposits\Policies\InspectionPolicy;
use App\Modules\Diaspora\Models\OwnerSnapshot;
use App\Modules\Diaspora\Policies\OwnerSnapshotPolicy;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams B5 owner/evidence media (owner snapshots, inspection photos) from the
 * private disk behind a short-TTL signed URL (media.download, SECURITY.md 10). The
 * signature proves the link was minted by us; membership/ownership is still
 * re-checked here through the owning model's Policy so a leaked link cannot cross
 * ownership. Never a stable public URL, never a path outside a known media row.
 */
class MediaDownloadController
{
    public function show(Request $request, TenantContext $tenant): Response
    {
        $path = (string) $request->query('path', '');
        $user = $request->user();

        if ($path === '' || ! $user) {
            abort(404);
        }

        $owner = $this->resolveOwner($path);
        if (! $owner) {
            abort(404);
        }

        // Bind the owning row's estate so the Policy's object-level checks resolve
        // on this tenant-agnostic web route.
        $estate = Estate::find($owner['estate_id']);
        if ($estate) {
            $tenant->set($estate);
        }

        if (! $this->authorizes($user, $owner)) {
            abort(403);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            abort(404);
        }

        return response($disk->get($path), 200, [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Map the requested private-disk path back to the B5 row that owns it. Only a
     * path that belongs to a known media row is ever served.
     *
     * @return array{kind:string, estate_id:int, unit_id:?int, model?:mixed}|null
     */
    private function resolveOwner(string $path): ?array
    {
        $snapshot = OwnerSnapshot::withoutEstateScope()->where('path', $path)->first();
        if ($snapshot) {
            return ['kind' => 'snapshot', 'estate_id' => (int) $snapshot->estate_id, 'unit_id' => $snapshot->unit_id];
        }

        $photo = InspectionPhoto::withoutEstateScope()->where('path', $path)->first();
        if ($photo) {
            $inspection = $photo->inspection;

            return ['kind' => 'inspection', 'estate_id' => (int) $photo->estate_id, 'unit_id' => $inspection?->unit_id, 'model' => $inspection];
        }

        return null;
    }

    /** @param  array{kind:string, estate_id:int, unit_id:?int, model?:mixed}  $owner */
    private function authorizes(User $user, array $owner): bool
    {
        return match ($owner['kind']) {
            'snapshot' => ($unit = Unit::withoutEstateScope()->find($owner['unit_id']))
                ? app(OwnerSnapshotPolicy::class)->view($user, $unit)
                : false,
            'inspection' => $owner['model']
                ? app(InspectionPolicy::class)->view($user, $owner['model'])
                : false,
            default => false,
        };
    }
}
