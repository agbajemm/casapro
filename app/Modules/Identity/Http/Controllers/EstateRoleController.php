<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\RoleGranted;
use App\Modules\Core\Automation\Events\RoleRevoked;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Policies\EstateRolePolicy;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

/**
 * Estate role grants (identity.md 2.7). Step-up gated (RequireStepUp) and audited.
 * Only an estate_admin may grant/revoke within their own estate; self-escalation
 * is blocked. Spatie teams: the team is the current estate.
 */
class EstateRoleController extends ApiController
{
    private const GRANTABLE = ['estate_admin', 'estate_manager', 'accountant', 'facility', 'security', 'resident'];

    public function __construct(
        private EstateRolePolicy $policy,
        private AuditWriter $audit,
        private TenantContext $tenant,
        private AutomationDispatcher $automation,
    ) {}

    public function index(Request $request, User $user): JsonResponse
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $this->scopeTeam();

        return $this->data([
            'user_id' => $user->id,
            'estate_id' => $this->tenant->id(),
            'roles' => $user->getRoleNames()->values(),
        ]);
    }

    public function grant(Request $request, User $user): JsonResponse
    {
        abort_unless($this->policy->grant($request->user()), 403);

        $validated = $request->validate(['role' => ['required', 'in:'.implode(',', self::GRANTABLE)]]);
        $role = $validated['role'];

        $this->scopeTeam();

        // Self-escalation block: a caller cannot grant themselves a role they do
        // not already administer (identity.md 3.8).
        if ($user->id === $request->user()->id && ! $request->user()->hasRole('estate_admin')) {
            return $this->error('forbidden', 'You cannot escalate your own roles.', ['role' => 'self_escalation_denied'], 403);
        }

        $user->assignRole($role);

        $this->audit->write(
            action: 'role.granted',
            estateId: $this->tenant->id(),
            actorId: $request->user()->id,
            subjectType: 'user',
            subjectId: $user->id,
            payload: ['role' => $role],
        );

        $this->automation->dispatch(new RoleGranted($this->tenant->id(), [
            'estate_id' => $this->tenant->id(),
            'user_id' => $user->id,
            'role' => $role,
            'actor_id' => $request->user()->id,
        ]));

        return $this->data([
            'user_id' => $user->id,
            'estate_id' => $this->tenant->id(),
            'roles' => $user->getRoleNames()->values(),
            'granted_by' => $request->user()->id,
            'granted_at' => now()->toIso8601String(),
        ], status: 201);
    }

    public function revoke(Request $request, User $user, string $role): JsonResponse
    {
        abort_unless($this->policy->revoke($request->user()), 403);

        $this->scopeTeam();
        $user->removeRole($role);

        $this->audit->write(
            action: 'role.revoked',
            estateId: $this->tenant->id(),
            actorId: $request->user()->id,
            subjectType: 'user',
            subjectId: $user->id,
            payload: ['role' => $role],
        );

        $this->automation->dispatch(new RoleRevoked($this->tenant->id(), [
            'estate_id' => $this->tenant->id(),
            'user_id' => $user->id,
            'role' => $role,
            'actor_id' => $request->user()->id,
        ]));

        return $this->data([
            'user_id' => $user->id,
            'roles' => $user->getRoleNames()->values(),
        ]);
    }

    private function scopeTeam(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id());
    }
}
