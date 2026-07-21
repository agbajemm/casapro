<?php

namespace App\Modules\Wifi\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiCredentialView;
use App\Modules\Wifi\Models\WifiNetwork;
use App\Modules\Wifi\Support\HtmlSanitizer;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * M9 demo data (build order Seeds). Estate, building, and one unit-scoped network
 * with encrypted credentials, a rotation coming due, and a seeded reveal-view
 * audit row. Idempotent; no-ops if the harbor-point base is absent.
 */
class WifiSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        $building = Building::withoutEstateScope()->where('estate_id', $estate->id)->first();
        $unit = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '12A')->first();
        $admin = User::where('email', 'admin@harborpoint.test')->first();
        $resident = User::where('email', 'resident1@harborpoint.test')->first();

        // Estate-wide guest network (shareable).
        $estateNet = WifiNetwork::firstOrCreate(
            ['estate_id' => $estate->id, 'scope' => 'estate', 'ssid' => 'HarborPoint-Guest'],
            [
                'security_type' => 'WPA2',
                'band' => '2.4GHz + 5GHz',
                'instructions_html' => HtmlSanitizer::clean('<p>Estate guest WiFi. Password rotates every 90 days.</p>'),
                'sharing_rule' => 'guest',
                'created_by' => $admin?->id,
                'rotation_interval_days' => 90,
                'rotation_due_at' => now()->addDays(5),
            ],
        );
        $this->credential($estateNet, 'harbor-guest-2026', $admin?->id, dueInDays: 5);

        // Building network.
        if ($building) {
            $buildingNet = WifiNetwork::firstOrCreate(
                ['estate_id' => $estate->id, 'scope' => 'building', 'scope_id' => $building->id, 'ssid' => 'HarborPoint-TowerA'],
                [
                    'security_type' => 'WPA3',
                    'instructions_html' => HtmlSanitizer::clean('<p>Tower A shared WiFi.</p>'),
                    'sharing_rule' => 'none',
                    'created_by' => $admin?->id,
                    'rotation_interval_days' => 90,
                    'rotation_due_at' => now()->addDays(30),
                ],
            );
            $this->credential($buildingNet, 'towerA-canopy-77', $admin?->id, dueInDays: 30);
        }

        // Unit-scoped network (visible only to that unit's active occupants).
        if ($unit) {
            $unitNet = WifiNetwork::firstOrCreate(
                ['estate_id' => $estate->id, 'scope' => 'unit', 'scope_id' => $unit->id, 'ssid' => 'HarborB-12A'],
                [
                    'security_type' => 'WPA2',
                    'band' => '5GHz preferred',
                    'instructions_html' => HtmlSanitizer::clean('<p>Join <b>HarborB-12A</b>. Router is in the utility cupboard.</p>'),
                    'sharing_rule' => 'none',
                    'created_by' => $admin?->id,
                    'rotation_interval_days' => 90,
                    'rotation_due_at' => now()->addDays(2), // rotation due soon
                ],
            );
            $unitCred = $this->credential($unitNet, 'coral-canopy-19', $admin?->id, dueInDays: 2);

            // A seeded reveal-view audit row.
            if ($resident && $unitCred) {
                WifiCredentialView::firstOrCreate(
                    ['estate_id' => $estate->id, 'credential_id' => $unitCred->id, 'viewer_id' => $resident->id],
                    [
                        'network_id' => $unitNet->id,
                        'scope' => 'unit',
                        'stepped_up' => false,
                        'revealed_at' => now()->subDay(),
                    ],
                );
            }
        }

        app(TenantContext::class)->clear();
    }

    private function credential(WifiNetwork $network, string $password, ?int $createdBy, int $dueInDays): ?WifiCredential
    {
        return WifiCredential::firstOrCreate(
            ['estate_id' => $network->estate_id, 'network_id' => $network->id, 'version' => 1],
            [
                'password' => $password,
                'status' => 'active',
                'effective_from' => now()->subDays(85),
                'rotation_due_at' => now()->addDays($dueInDays),
                'created_by' => $createdBy,
            ],
        );
    }
}
