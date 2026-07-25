<?php

namespace App\Modules\Core\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\Approval;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\AuthService;
use App\Modules\Identity\Models\Unit;
use App\Modules\Core\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

/**
 * Web (Sanctum SPA / session) authentication for the Inertia consoles
 * (PLAYBOOK 2.3, 2.5). Distinct from the API token login in AuthController: this
 * establishes a web session so the HQ, Estate console, and Resident shells are
 * reachable in a browser. Reuses the AuthService lockout/uniform-failure ledger;
 * CSRF is applied by the web middleware group; 2FA is enforced where enrolled.
 */
class WebAuthController extends Controller
{
    private const STAFF_ROLES = ['estate_admin', 'estate_manager', 'accountant', 'facility', 'security'];

    public function __construct(private AuthService $auth, private TwoFactorService $twoFactor) {}

    public function show(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Shared lockout + uniform-failure message (enumeration resistance).
        $user = $this->auth->attempt($data['email'], $data['password']);

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        // 2FA challenge where enrolled: stash the pending user and defer login.
        if ($this->twoFactor->isEnabled($user)) {
            $request->session()->put('login.2fa.user_id', $user->id);

            return redirect()->route('login.challenge');
        }

        return $this->completeLogin($request, $user);
    }

    public function showChallenge(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/LoginChallenge');
    }

    public function challenge(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);

        $userId = $request->session()->get('login.2fa.user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $this->auth->verifyTotp($user, $request->string('code'))) {
            throw ValidationException::withMessages(['code' => 'That code is incorrect.']);
        }

        $request->session()->forget('login.2fa.user_id');

        return $this->completeLogin($request, $user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // --- Role landings (the authenticated Inertia entry points) --------------

    public function console(Request $request, Estate $estate): Response
    {
        $this->authorizeEstateStaff($request->user(), $estate);

        // TenantContext is bound by the estate middleware, so these queries are
        // estate-scoped automatically (BelongsToEstate).
        $units = Unit::with('activeOccupancies')
            ->orderBy('block')
            ->orderBy('label')
            ->get()
            ->map(function (Unit $unit) {
                $occupancy = $unit->activeOccupancies->first();

                return [
                    'id' => $unit->id,
                    'block' => $unit->block,
                    'floor' => $unit->floor,
                    'label' => $unit->label,
                    'type' => $unit->type,
                    'status' => $occupancy ? 'occupied' : 'vacant',
                    'active_occupancy' => $occupancy
                        ? ['id' => $occupancy->id, 'role' => $occupancy->role, 'user_id' => $occupancy->user_id]
                        : null,
                ];
            });

        return Inertia::render('Identity/Units', [
            'units' => $units,
            'approvalsCount' => Approval::where('status', 'pending')->count(),
        ]);
    }

    public function approvals(Request $request, Estate $estate): Response
    {
        $this->authorizeEstateStaff($request->user(), $estate);

        $approvals = Approval::where('status', 'pending')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Approval $approval) => [
                'id' => $approval->id,
                'action' => $approval->action,
                'required_role' => $approval->required_role,
                'requires_step_up' => (bool) $approval->requires_step_up,
                'created_at' => $approval->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Identity/Approvals', ['approvals' => $approvals]);
    }

    /** Console surfaces are staff-only: residents and stayers use /home. */
    private function authorizeEstateStaff(User $user, Estate $estate): void
    {
        abort_unless($user->belongsToEstate($estate->id), 403);

        $membership = $user->estates()
            ->wherePivot('status', 'active')
            ->where('estates.id', $estate->id)
            ->first();

        $role = $membership?->pivot?->getAttribute('role');

        abort_unless(in_array($role, self::STAFF_ROLES, true), 403);
    }

    public function home(): Response
    {
        return Inertia::render('Auth/Home');
    }

    public function verifyNotice(): Response
    {
        return Inertia::render('Auth/VerifyEmail');
    }

    private function completeLogin(Request $request, User $user): RedirectResponse
    {
        Auth::guard('web')->login($user);
        // Regenerate the session id on privilege change (SECURITY.md 1.2, 4.4).
        $request->session()->regenerate();

        return redirect()->intended($this->landingFor($user));
    }

    /** hq_admin to /hq, staff/managers to their estate console, residents to /home. */
    private function landingFor(User $user): string
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        if ($user->hasRole('hq_admin')) {
            return route('hq.home');
        }

        $membership = $user->estates()->wherePivot('status', 'active')->first();

        if ($membership && in_array($membership->pivot->role, self::STAFF_ROLES, true)) {
            return route('console.home', ['estate' => $membership->slug]);
        }

        return route('resident.home');
    }
}
