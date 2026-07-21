<?php

namespace App\Modules\Identity\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Invitation;
use App\Modules\Identity\Models\MoveFlow;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * B1 Identity demo data (build order B1 Seeds). Additive and idempotent: a closed
 * occupancy for history, invitations in mixed states, and one open move-flow.
 */
class IdentitySeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        $unit12A = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '12A')->first();
        $unit07B = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '7B')->first();
        $residentC = User::where('email', 'resident3@harborpoint.test')->first();
        $admin = User::where('email', 'admin@harborpoint.test')->first();

        // A closed occupancy on 12A for history (a prior tenant who moved out).
        if ($unit12A) {
            $priorTenant = User::firstOrCreate(
                ['email' => 'prior-tenant@harborpoint.test'],
                ['name' => 'Bola Ade', 'password' => Str::random(40), 'locale' => 'en'],
            );

            UnitOccupancy::withoutEstateScope()->firstOrCreate(
                ['estate_id' => $estate->id, 'unit_id' => $unit12A->id, 'user_id' => $priorTenant->id, 'role' => 'tenant'],
                [
                    'status' => 'closed',
                    'starts_at' => now()->subYears(2),
                    'ends_at' => now()->subMonths(8),
                    'close_reason' => 'lease_end',
                    'clearance' => [
                        'debts_settled' => ['state' => 'passed'],
                        'access_media_returned' => ['state' => 'passed'],
                        'deposit_reconciled' => ['state' => 'passed'],
                    ],
                ],
            );
        }

        // Invitations in mixed states.
        if ($admin) {
            Invitation::withoutEstateScope()->firstOrCreate(
                ['estate_id' => $estate->id, 'email' => 'pending-invite@harborpoint.test'],
                [
                    'name' => 'Chika Nwosu', 'role' => 'tenant', 'status' => 'pending',
                    'token_hash' => hash('sha256', Str::random(40)),
                    'invited_by' => $admin->id, 'expires_at' => now()->addDays(6),
                ],
            );

            Invitation::withoutEstateScope()->firstOrCreate(
                ['estate_id' => $estate->id, 'email' => 'revoked-invite@harborpoint.test'],
                [
                    'name' => 'Sade Coker', 'role' => 'tenant', 'status' => 'revoked',
                    'token_hash' => hash('sha256', Str::random(40)),
                    'invited_by' => $admin->id, 'expires_at' => now()->subDays(1),
                ],
            );
        }

        // One open move-in flow on the tenant occupancy for 7B.
        if ($unit07B && $residentC) {
            $occupancy = UnitOccupancy::withoutEstateScope()
                ->where('estate_id', $estate->id)->where('unit_id', $unit07B->id)
                ->where('user_id', $residentC->id)->first();

            if ($occupancy) {
                MoveFlow::withoutEstateScope()->firstOrCreate(
                    ['estate_id' => $estate->id, 'occupancy_id' => $occupancy->id, 'type' => 'move_in'],
                    [
                        'status' => 'in_progress',
                        'steps' => [
                            ['key' => 'agreement_signed', 'state' => 'done', 'note' => null],
                            ['key' => 'access_media_issued', 'state' => 'pending', 'note' => null],
                            ['key' => 'meter_baseline', 'state' => 'pending', 'note' => null],
                            ['key' => 'welcome_pack', 'state' => 'pending', 'note' => null],
                        ],
                    ],
                );
            }
        }
    }
}
