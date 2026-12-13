<?php

namespace App\Modules\Ops\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Ops\Models\Asset;
use App\Modules\Ops\Models\AssetService;
use App\Modules\Ops\Models\Incident;
use App\Modules\Ops\Models\MaintenanceSchedule;
use App\Modules\Ops\Models\OpsGeofence;
use App\Modules\Ops\Models\Shift;
use App\Modules\Ops\Models\ShiftAttendance;
use App\Modules\Ops\Models\SosAlert;
use App\Modules\Ops\Models\StaffProfile;
use App\Modules\Ops\Models\Ticket;
use App\Modules\Ops\Models\Vendor;
use App\Modules\Ops\Models\VendorDocument;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\Support\DemoPhone;
use Illuminate\Database\Seeder;

/**
 * Idempotent M6 Operations demo data (firstOrCreate/updateOrCreate). No-ops when no
 * estate exists, so it is safe to run standalone. Not registered in the shared
 * DatabaseSeeder (see REQUESTS): the parent wires it. Seeds tickets across states
 * with one SLA breach, an asset with service history and a due schedule, staff with
 * a shift and attendance, a vendor with an expiring document, and a live incident
 * linked to an SOS alert.
 */
class OpsSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::query()->orderBy('id')->first();

        if (! $estate) {
            return; // Nothing to anchor operations data to.
        }

        app(TenantContext::class)->set($estate);

        $unit = $this->anchorUnit($estate->id);
        $reporter = $this->anchorReporter($estate);

        $this->seedGeofence($estate->id);
        $this->seedTickets($estate->id, $unit?->id, $reporter?->id);
        $this->seedAssets($estate->id);
        $this->seedStaff($estate->id);
        $this->seedVendor($estate->id);
        $this->seedIncidentWithSos($estate->id, $unit?->id, $reporter?->id);
    }

    private function anchorUnit(int $estateId): ?Unit
    {
        $building = Building::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'name' => 'Ops Tower'],
            ['label' => 'O'],
        );

        return Unit::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'building_id' => $building->id, 'label' => 'OPS-1'],
            ['type' => '3br', 'sqm' => 120],
        );
    }

    private function anchorReporter(Estate $estate): ?User
    {
        $existing = $estate->members()->wherePivot('status', 'active')->first();

        if ($existing) {
            return $existing;
        }

        $user = User::firstOrCreate(
            ['email' => 'ops-resident@casapro.seed'],
            ['name' => 'Ops Resident', 'password' => 'seeded-password-hash', 'locale' => 'en'],
        );

        $estate->members()->syncWithoutDetaching([$user->id => ['role' => 'resident', 'status' => 'active']]);

        return $user;
    }

    private function seedGeofence(int $estateId): void
    {
        OpsGeofence::updateOrCreate(
            ['estate_id' => $estateId],
            ['center_lat' => 6.4281, 'center_lng' => 3.4219, 'radius_m' => 300],
        );
    }

    private function seedTickets(int $estateId, ?int $unitId, ?int $reporterId): void
    {
        // Open ticket, healthy SLA.
        Ticket::updateOrCreate(
            ['estate_id' => $estateId, 'reference' => 'SEED-TKT-OPEN'],
            [
                'reported_by' => $reporterId,
                'unit_id' => $unitId,
                'category' => 'plumbing',
                'priority' => 'normal',
                'title' => 'Dripping tap in the lobby',
                'description' => 'Slow drip at the ground floor washroom.',
                'status' => 'open',
                'respond_by' => now()->addHours(6),
                'resolve_by' => now()->addDays(2),
                'breached' => false,
            ],
        );

        // In-progress ticket that is BREACHING its resolve SLA.
        Ticket::updateOrCreate(
            ['estate_id' => $estateId, 'reference' => 'SEED-TKT-BREACH'],
            [
                'reported_by' => $reporterId,
                'unit_id' => $unitId,
                'category' => 'electrical',
                'priority' => 'high',
                'title' => 'Corridor lights flickering',
                'description' => 'Third floor corridor lighting is intermittent.',
                'status' => 'in_progress',
                'respond_by' => now()->subHours(20),
                'resolve_by' => now()->subHours(2),
                'breached' => true,
            ],
        );

        // Closed and rated ticket.
        Ticket::updateOrCreate(
            ['estate_id' => $estateId, 'reference' => 'SEED-TKT-RATED'],
            [
                'reported_by' => $reporterId,
                'unit_id' => $unitId,
                'category' => 'lift',
                'priority' => 'normal',
                'title' => 'Lift button sticking',
                'description' => 'Button for the 5th floor needed a firm press.',
                'status' => 'closed',
                'respond_by' => now()->subDays(3),
                'resolve_by' => now()->subDays(2),
                'breached' => false,
                'closed_at' => now()->subDay(),
                'rating_stars' => 5,
                'rating_note' => 'Fixed quickly, thank you.',
                'rated_at' => now()->subHours(20),
            ],
        );
    }

    private function seedAssets(int $estateId): void
    {
        $asset = Asset::updateOrCreate(
            ['estate_id' => $estateId, 'serial' => 'GEN-0001'],
            [
                'name' => 'Main Generator',
                'category' => 'genset',
                'location' => 'Plant room',
                'warranty_expires_at' => now()->addYear(),
                'status' => 'active',
            ],
        );

        AssetService::updateOrCreate(
            ['estate_id' => $estateId, 'asset_id' => $asset->id, 'performed_by' => 'PowerCare Ltd'],
            ['serviced_at' => now()->subMonths(2), 'cost' => 4_500_000, 'notes' => 'Oil change and filter.'],
        );

        MaintenanceSchedule::updateOrCreate(
            ['estate_id' => $estateId, 'asset_id' => $asset->id, 'cadence' => 'quarterly'],
            ['next_due_at' => now()->addDays(3), 'status' => 'active'],
        );
    }

    private function seedStaff(int $estateId): void
    {
        $staff = StaffProfile::updateOrCreate(
            ['estate_id' => $estateId, 'name' => 'Emeka Guard'],
            ['role' => 'guard', 'phone' => DemoPhone::make(5), 'employment_type' => 'full_time', 'active' => true],
        );

        $shift = Shift::updateOrCreate(
            ['estate_id' => $estateId, 'staff_id' => $staff->id, 'qr_token' => 'shiftqr_seed_0001'],
            [
                'starts_at' => now()->startOfDay()->addHours(6),
                'ends_at' => now()->startOfDay()->addHours(18),
                'location' => 'Main gate',
                'status' => 'active',
            ],
        );

        ShiftAttendance::updateOrCreate(
            ['estate_id' => $estateId, 'shift_id' => $shift->id, 'direction' => 'in'],
            [
                'staff_id' => $staff->id,
                'recorded_at' => now()->startOfDay()->addHours(6)->addMinutes(2),
                'lat' => 6.4281,
                'lng' => 3.4219,
                'geofence_ok' => true,
                'qr_token' => $shift->qr_token,
            ],
        );
    }

    private function seedVendor(int $estateId): void
    {
        $vendor = Vendor::updateOrCreate(
            ['estate_id' => $estateId, 'name' => 'LiftCare Nigeria'],
            ['category' => 'lift', 'contact_name' => 'Bola A.', 'phone' => DemoPhone::make(6), 'doc_status' => 'expiring', 'status' => 'active'],
        );

        // Document expiring inside the 7-day alert band.
        VendorDocument::updateOrCreate(
            ['estate_id' => $estateId, 'vendor_id' => $vendor->id, 'kind' => 'insurance'],
            ['upload_token' => 'utok_seed_insurance', 'expires_at' => now()->addDays(5), 'status' => 'expiring'],
        );
    }

    private function seedIncidentWithSos(int $estateId, ?int $unitId, ?int $reporterId): void
    {
        $sos = SosAlert::updateOrCreate(
            ['estate_id' => $estateId, 'source' => 'panic', 'category' => 'medical'],
            [
                'raised_by' => $reporterId,
                'unit_id' => $unitId,
                'status' => 'raised',
                'location' => 'Block A lobby',
            ],
        );

        Incident::updateOrCreate(
            ['estate_id' => $estateId, 'title' => 'Medical assistance requested'],
            [
                'reported_by' => $reporterId,
                'category' => 'medical',
                'description' => 'Resident reported feeling faint in the lobby.',
                'severity' => 'high',
                'occurred_at' => now()->subMinutes(15),
                'location' => 'Block A lobby',
                'sos_alert_id' => $sos->id,
                'status' => 'open',
            ],
        );
    }
}
