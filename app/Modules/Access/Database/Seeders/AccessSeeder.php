<?php

namespace App\Modules\Access\Database\Seeders;

use App\Models\User;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Models\GateLog;
use App\Modules\Access\Models\NetworkFlag;
use App\Modules\Access\Models\SosAlert;
use App\Modules\Access\Models\Vehicle;
use App\Modules\Access\Models\Visitor;
use App\Modules\Access\Models\WatchlistEntry;
use App\Modules\Access\Services\AccessCodeService;
use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\SignedToken;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\Support\DemoPhone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * M2 demo data (build order Seeds). Active codes of each type plus one expired,
 * gate logs with photos, vehicles, a watchlist entry with a shared network flag,
 * and a raised SOS. Idempotent; no-ops if the harbor-point base is absent. The
 * SOS acknowledge/resolve lifecycle is B4-owned (Ops); this seeds only the raise.
 */
class AccessSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        $unit = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '12A')->first();
        $security = User::where('email', 'security@harborpoint.test')->first();
        $residentA = User::where('email', 'resident1@harborpoint.test')->first();
        $occupancy = $unit ? UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estate->id)->where('unit_id', $unit->id)
            ->where('user_id', $residentA?->id)->first() : null;

        if (! $unit || ! $security || ! $residentA) {
            return;
        }

        $service = app(AccessCodeService::class);

        // A visitor profile for the recurring driver code.
        $visitor = Visitor::firstOrCreate(
            ['estate_id' => $estate->id, 'name' => 'Emeka Driver'],
            ['created_by' => $residentA->id, 'phone' => DemoPhone::make(1)],
        );

        $this->seedCode($service, $estate, $unit, $residentA, $occupancy, 'single', 'visitor', '100001', now()->addDay());
        $this->seedCode($service, $estate, $unit, $residentA, $occupancy, 'multi', 'visitor', '100002', now()->addWeek(), maxUses: 5);
        $this->seedCode($service, $estate, $unit, $residentA, $occupancy, 'recurring', 'visitor', '100003', now()->addMonths(3), visitorId: $visitor->id, schedule: ['days' => ['mon', 'tue', 'wed', 'thu', 'fri'], 'from' => '07:00', 'to' => '19:00']);

        // One expired code (window in the past).
        $this->seedCode($service, $estate, $unit, $residentA, $occupancy, 'single', 'visitor', '100099', now()->subDay(), startsAt: now()->subDays(3), status: 'active');

        // Gate logs with a photo path (photo served via short-TTL signed URL).
        GateLog::firstOrCreate(
            ['estate_id' => $estate->id, 'visitor_name' => 'Emeka Driver', 'type' => 'code'],
            [
                'unit_id' => $unit->id,
                'verified_by' => $security->id,
                'direction' => 'in',
                'verdict' => 'allow',
                'reason' => 'Valid code, within window',
                'gate' => 'gate-1',
                'photo_path' => 'estates/'.$estate->id.'/gate/seed-emeka.jpg',
                'entered_at' => now()->subHours(2),
            ],
        );
        GateLog::firstOrCreate(
            ['estate_id' => $estate->id, 'visitor_name' => 'Unknown caller', 'type' => 'code'],
            [
                'verified_by' => $security->id,
                'direction' => 'in',
                'verdict' => 'deny',
                'reason' => 'expired',
                'gate' => 'gate-1',
            ],
        );

        // Vehicle registry.
        Vehicle::firstOrCreate(
            ['estate_id' => $estate->id, 'plate_normalized' => Access::normalizePlate('LAG-123-XY')],
            [
                'unit_id' => $unit->id,
                'occupancy_id' => $occupancy?->id,
                'created_by' => $residentA->id,
                'plate' => 'LAG-123-XY',
                'make' => 'Toyota',
                'model' => 'Prado',
                'colour' => 'black',
            ],
        );

        // Watchlist entry promoted to a shared network flag with a due-process note.
        $note = 'Damaged pool furniture, refused to pay. Photos on file, resident notified 2026-07-10.';
        $flag = NetworkFlag::firstOrCreate(
            ['plate_normalized' => Access::normalizePlate('OGN-889-ZZ')],
            [
                'public_id' => 'nf_seed'.$estate->id,
                'shared_by_estate_id' => $estate->id,
                'created_by' => $security->id,
                'subject_type' => 'plate',
                'name' => 'Flagged Contractor',
                'categories' => ['property_damage'],
                'due_process_note' => $note,
            ],
        );
        WatchlistEntry::firstOrCreate(
            ['estate_id' => $estate->id, 'plate_normalized' => Access::normalizePlate('OGN-889-ZZ')],
            [
                'created_by' => $security->id,
                'subject_type' => 'plate',
                'name' => 'Flagged Contractor',
                'reason' => 'Property damage, unpaid',
                'due_process_note' => $note,
                'categories' => ['property_damage'],
                'network_flag_id' => $flag->id,
            ],
        );

        // A raised SOS (B4/Ops owns the resolve lifecycle).
        SosAlert::firstOrCreate(
            ['estate_id' => $estate->id, 'note' => 'Intruder at Gate 2'],
            [
                'raised_by' => $security->id,
                'unit_id' => null,
                'kind' => 'panic',
                'lat' => 6.4281,
                'lng' => 3.4219,
                'status' => 'raised',
                'raised_at' => now()->subMinutes(30),
            ],
        );

        app(TenantContext::class)->clear();
    }

    private function seedCode(
        AccessCodeService $service,
        Estate $estate,
        Unit $unit,
        User $actor,
        ?UnitOccupancy $occupancy,
        string $type,
        string $purpose,
        string $code,
        Carbon $endsAt,
        ?Carbon $startsAt = null,
        ?int $maxUses = null,
        ?int $visitorId = null,
        ?array $schedule = null,
        string $status = 'active',
    ): void {
        $signed = SignedToken::issue('gate');

        AccessCode::firstOrCreate(
            ['estate_id' => $estate->id, 'code_hash' => $service->codeHash($estate->id, $code)],
            [
                'unit_id' => $unit->id,
                'occupancy_id' => $occupancy?->id,
                'created_by' => $actor->id,
                'visitor_id' => $visitorId,
                'type' => $type,
                'purpose' => $purpose,
                'code' => $code,
                'qr_token_hash' => $signed['hash'],
                'status' => $status,
                'starts_at' => $startsAt ?? now(),
                'ends_at' => $endsAt,
                'schedule' => $schedule,
                'uses' => 0,
                'max_uses' => $maxUses ?? ($type === 'single' ? 1 : null),
            ],
        );
    }
}
