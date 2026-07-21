<?php

namespace App\Modules\Ops\Support;

use App\Modules\AI\Contracts\ManagerData;
use App\Modules\AI\Contracts\TicketCreation;
use App\Modules\Ops\Models\Asset;
use App\Modules\Ops\Models\Incident;
use App\Modules\Ops\Models\MaintenanceSchedule;
use App\Modules\Ops\Models\Muster;
use App\Modules\Ops\Models\Shift;
use App\Modules\Ops\Models\ShiftAttendance;
use App\Modules\Ops\Models\SosAlert;
use App\Modules\Ops\Models\StaffProfile;
use App\Modules\Ops\Models\Ticket;
use App\Modules\Ops\Models\Vendor;
use App\Modules\Ops\Policies\AssetPolicy;
use App\Modules\Ops\Policies\AttendancePolicy;
use App\Modules\Ops\Policies\IncidentPolicy;
use App\Modules\Ops\Policies\MaintenanceSchedulePolicy;
use App\Modules\Ops\Policies\MusterPolicy;
use App\Modules\Ops\Policies\ShiftPolicy;
use App\Modules\Ops\Policies\SosPolicy;
use App\Modules\Ops\Policies\StaffProfilePolicy;
use App\Modules\Ops\Policies\TicketPolicy;
use App\Modules\Ops\Policies\VendorPolicy;
use App\Modules\Ops\Services\ManagerDataAdapter;
use App\Modules\Ops\Services\TicketCreationAdapter;
use Illuminate\Support\Facades\Gate;

/**
 * One-time boot wiring for M6 Operations, invoked from app/Modules/Ops/api.php.
 * Registers the Ops policy map and binds the real TicketCreation service over
 * B6's stub. Per-app-instance guard so it re-registers on the rebuilt test
 * container (mirrors the B2 ModuleBootstrap pattern).
 */
class ModuleBootstrap
{
    public static function boot(): void
    {
        if (app()->bound('casapro.ops.booted')) {
            return;
        }
        app()->instance('casapro.ops.booted', true);

        self::registerPolicies();
        self::bindSeams();
    }

    private static function registerPolicies(): void
    {
        // Several ops policies key off shared or auxiliary tables, so map the ones
        // Gate resolves from a model argument here and invoke the rest directly via
        // policyAllows() in the controllers (ShiftPolicy, AttendancePolicy,
        // MaintenanceSchedulePolicy, MusterPolicy).
        $map = [
            Ticket::class => TicketPolicy::class,
            Asset::class => AssetPolicy::class,
            MaintenanceSchedule::class => MaintenanceSchedulePolicy::class,
            StaffProfile::class => StaffProfilePolicy::class,
            Shift::class => ShiftPolicy::class,
            ShiftAttendance::class => AttendancePolicy::class,
            Vendor::class => VendorPolicy::class,
            Incident::class => IncidentPolicy::class,
            SosAlert::class => SosPolicy::class,
            Muster::class => MusterPolicy::class,
        ];

        foreach ($map as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    private static function bindSeams(): void
    {
        // Ops provides the real implementation of B6's create_ticket seam, scoped
        // to the calling resident, overriding B6's placeholder stub.
        app()->bind(TicketCreation::class, TicketCreationAdapter::class);

        // The Manager Copilot read seam (ManagerData) is operationally centered, so
        // Ops binds it. It reads across B4 (tickets, amenity usage, attendance) plus
        // a guarded best-effort read of B2 arrears, B3 gate activity, and Identity
        // occupancy. Bound with bind (not bindIf) so it wins over B6's stub.
        app()->bind(ManagerData::class, ManagerDataAdapter::class);
    }
}
