<?php

namespace App\Modules\Diaspora\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Diaspora\Models\OwnerSnapshot;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Demo data (B5.md): an owner (resident1) with a dashboard-ready unit (Tower A
 * 12A) and one rendered monthly Owner Report with an NGN and USD stamp. The FX
 * rate is stamped immutably at issue time so the USD projection never drifts.
 * Idempotent.
 */
class DiasporaSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        $unit = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '12A')->first();
        $owner = User::where('email', 'resident1@harborpoint.test')->first();
        if (! $unit || ! $owner) {
            return;
        }

        $period = now()->subMonth()->format('Y-m');
        $rate = 1620.50;

        OwnerReport::updateOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit->id, 'period' => $period],
            [
                'owner_user_id' => $owner->id,
                'verdict_state' => 'green',
                'headline' => 'All settled, one minor ticket open.',
                'verdict_line' => 'Your unit is fully occupied, paid up, and well kept.',
                'kpi_strip' => [
                    ['label' => 'Occupancy', 'value' => 'Occupied', 'tone' => 'positive'],
                    ['label' => 'Service charge', 'value_kobo' => 0, 'display' => 'Paid', 'tone' => 'positive'],
                    ['label' => 'Rent status', 'value' => 'Current', 'tone' => 'positive'],
                    ['label' => 'Open tickets', 'value' => 1, 'tone' => 'neutral'],
                ],
                'narrative' => 'This month was quiet. The unit remains in residence with rent current and the service charge paid in full. One minor maintenance ticket is open and being handled.',
                'needs_attention' => [
                    ['item' => 'AC servicing ticket open', 'severity' => 'low', 'evidence_ref' => 'ticket:3301'],
                ],
                'evidence' => [
                    ['kind' => 'snapshot', 'captured_at' => now()->subDays(3)->toIso8601String(), 'url' => null],
                ],
                'fx' => ['base' => 'NGN', 'quote' => 'USD', 'rate' => $rate, 'rate_stamped_at' => now()->subMonth()->startOfMonth()->toIso8601String()],
                'generated_by' => 'system',
                'label' => 'Monthly owner report',
                'delivery' => ['in_app' => true, 'email' => true, 'parity' => 'identical'],
                'issued_at' => now()->subMonth()->startOfMonth(),
            ],
        );

        OwnerSnapshot::firstOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit->id, 'slot' => 'lobby_entrance'],
            [
                'path' => 'estates/'.$estate->id.'/snapshots/'.$unit->id.'/lobby_0728.jpg',
                'source' => 'upload',
                'captured_at' => now()->subDays(3),
            ],
        );
    }
}
