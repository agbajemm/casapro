<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Core\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

class MeController extends ApiController
{
    public function __construct(private TwoFactorService $twoFactor) {}

    /** GET /api/v1/me */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        $isHqAdmin = $user->hasRole('hq_admin');

        return $this->data([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => null,
            'locale' => $user->locale,
            'totp_enabled' => $this->twoFactor->isEnabled($user),
            'is_hq_admin' => $isHqAdmin,
        ]);
    }

    /** GET /api/v1/me/estates: powers the Flutter estate switcher (PLAYBOOK 4.3). */
    public function estates(Request $request): JsonResponse
    {
        $estates = $request->user()->estates()
            ->wherePivot('status', 'active')
            ->get()
            ->groupBy('id')
            ->map(function ($group) {
                $estate = $group->first();

                return [
                    'estate_id' => $estate->id,
                    'name' => $estate->name,
                    'slug' => $estate->slug,
                    'type' => $estate->type,
                    'roles' => $group->pluck('pivot.role')->unique()->values(),
                    'branding' => [
                        'accent_hex' => $estate->branding['accent_hex'] ?? null,
                        'logo_url' => null,
                    ],
                ];
            })
            ->values();

        return $this->data($estates);
    }

    /** GET /api/v1/me/occupancies */
    public function occupancies(Request $request): JsonResponse
    {
        $occupancies = $request->user()->occupancies()
            ->with(['unit' => fn ($q) => $q->withoutGlobalScope('estate')])
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'estate_id' => $o->estate_id,
                'unit_id' => $o->unit_id,
                'unit_label' => $o->unit?->label,
                'role' => $o->role,
                'status' => $o->status,
                'starts_at' => $o->starts_at?->toIso8601String(),
                'ends_at' => $o->ends_at?->toIso8601String(),
            ])
            ->values();

        return $this->data($occupancies);
    }

    /** GET /api/v1/me/notification-preferences */
    public function notificationPreferences(Request $request): JsonResponse
    {
        $pref = NotificationPreference::firstOrCreate(
            ['user_id' => $request->user()->id, 'estate_id' => null],
            NotificationPreference::defaults(),
        );

        return $this->data($this->preferencePayload($pref));
    }

    /** PUT /api/v1/me/notification-preferences (partial) */
    public function updateNotificationPreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'channels' => ['sometimes', 'array'],
            'channels.in_app' => ['sometimes', 'boolean'],
            'channels.email' => ['sometimes', 'boolean'],
            'channels.push' => ['sometimes', 'boolean'],
            'categories' => ['sometimes', 'array'],
            'quiet_hours' => ['sometimes', 'nullable', 'array'],
            // Push (B9): the community-copy preview level (push.md Section 2).
            'preview_level' => ['sometimes', 'in:full,sender,generic'],
        ]);

        $pref = NotificationPreference::firstOrCreate(
            ['user_id' => $request->user()->id, 'estate_id' => null],
            NotificationPreference::defaults(),
        );

        $pref->fill([
            'channels' => array_merge($pref->channels ?? [], $validated['channels'] ?? []),
            'categories' => array_merge($pref->categories ?? [], $validated['categories'] ?? []),
            'quiet_hours' => array_key_exists('quiet_hours', $validated) ? $validated['quiet_hours'] : $pref->quiet_hours,
        ]);

        if (array_key_exists('preview_level', $validated)) {
            $pref->preview_level = $validated['preview_level'];
        }

        $pref->save();

        return $this->data($this->preferencePayload($pref));
    }

    private function preferencePayload(NotificationPreference $pref): array
    {
        return [
            'channels' => $pref->channels,
            // Every push category exposes its push key (B9), defaulting to on.
            'categories' => $pref->categoriesWithPush(),
            'quiet_hours' => $pref->quiet_hours,
            'preview_level' => $pref->previewLevel(),
        ];
    }
}
