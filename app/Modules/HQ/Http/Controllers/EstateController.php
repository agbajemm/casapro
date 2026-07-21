<?php

namespace App\Modules\HQ\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\HQ\Http\Requests\StoreEstateRequest;
use App\Modules\HQ\Http\Requests\UpdateEstateRequest;
use App\Modules\HQ\Services\OnboardingService;
use App\Modules\Identity\Models\Invitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * HQ estate onboarding and management (core.md 2.1). NO-TENANT; hq_admin only.
 * All tenant-data reads use withoutEstateScope() (legal only inside HQ).
 */
class EstateController extends ApiController
{
    public function __construct(private OnboardingService $onboarding) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Estate::class);

        $page = Estate::orderByDesc('id')->cursorPaginate($request->integer('per_page', 25));

        return $this->paginated($page, fn (Estate $e) => $this->summary($e));
    }

    public function store(StoreEstateRequest $request): JsonResponse
    {
        $this->authorize('create', Estate::class);

        $estate = Estate::create([
            'name' => $request->string('name'),
            'slug' => $request->string('slug'),
            'type' => $request->string('type'),
            'status' => 'onboarding',
            'branding' => ['accent_hex' => $request->input('branding.accent_hex')],
            'settings' => ['onboarding' => ['completed_steps' => ['profile']]],
        ]);

        return $this->data($this->detail($estate), status: 201);
    }

    public function show(Request $request, Estate $estate): JsonResponse
    {
        $this->authorize('view', Estate::class);

        return $this->data($this->detail($estate));
    }

    public function update(UpdateEstateRequest $request, Estate $estate): JsonResponse
    {
        $this->authorize('update', Estate::class);

        $estate->fill($request->only(['name', 'type', 'status']));
        if ($request->has('branding')) {
            $estate->branding = array_merge($estate->branding ?? [], $request->input('branding'));
        }
        if ($request->has('settings')) {
            $estate->settings = array_merge($estate->settings ?? [], $request->input('settings'));
        }
        $estate->save();

        return $this->data($this->detail($estate));
    }

    public function onboarding(Request $request, Estate $estate): JsonResponse
    {
        $this->authorize('view', Estate::class);

        return $this->data($this->onboarding->state($estate));
    }

    public function advanceOnboarding(Request $request, Estate $estate): JsonResponse
    {
        $this->authorize('update', Estate::class);

        $validated = $request->validate(['step' => ['required', 'in:profile,plan,features,admin']]);

        return $this->data($this->onboarding->completeStep($estate, $validated['step']));
    }

    public function provisionAdmin(Request $request, Estate $estate): JsonResponse
    {
        $this->authorize('provision', Estate::class);

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $rawToken = 'inv_'.Str::random(40);

        $invitation = Invitation::withoutEstateScope()->create([
            'estate_id' => $estate->id,
            'email' => $validated['email'],
            'name' => $validated['name'],
            'role' => 'estate_admin',
            'token_hash' => hash('sha256', $rawToken),
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(7),
        ]);

        $this->onboarding->completeStep($estate, 'admin');

        return $this->data([
            'invitation_id' => $invitation->id,
            'email' => $invitation->email,
            'role' => 'estate_admin',
            'link' => "https://{$estate->slug}.casaproos.com/join?token={$rawToken}",
        ], status: 201);
    }

    private function summary(Estate $e): array
    {
        return [
            'id' => $e->id,
            'name' => $e->name,
            'slug' => $e->slug,
            'type' => $e->type,
            'status' => $e->status,
            'plan_id' => $e->plan_id,
        ];
    }

    private function detail(Estate $e): array
    {
        return $this->summary($e) + [
            'branding' => [
                'accent_hex' => $e->branding['accent_hex'] ?? null,
                'logo_url' => null,
            ],
            'onboarding' => $this->onboarding->state($e),
            'created_at' => $e->created_at->toIso8601String(),
        ];
    }
}
