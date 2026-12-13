<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Access\Database\Seeders\AccessSeeder;
use App\Modules\Amenities\Database\Seeders\AmenitySeeder;
use App\Modules\Badge\Database\Seeders\BadgeSeeder;
use App\Modules\Billing\Database\Seeders\BillingSeeder;
use App\Modules\Community\Database\Seeders\CommunitySeeder;
use App\Modules\Core\Database\Seeders\AutomationSeeder;
use App\Modules\Core\Database\Seeders\CoreSeeder;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\Plan;
use App\Modules\Deliveries\Database\Seeders\DeliverySeeder;
use App\Modules\Deposits\Database\Seeders\DepositsSeeder;
use App\Modules\Diaspora\Database\Seeders\DiasporaSeeder;
use App\Modules\Identity\Database\Seeders\IdentitySeeder;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Messaging\Database\Seeders\MessagingSeeder;
use App\Modules\Ops\Database\Seeders\OpsSeeder;
use App\Modules\Push\Database\Seeders\PushSeeder;
use App\Modules\Shortlet\Database\Seeders\ShortletSeeder;
use App\Modules\Tours\Database\Seeders\ToursSeeder;
use App\Modules\Utilities\Database\Seeders\UtilitiesSeeder;
use App\Modules\Wifi\Database\Seeders\WifiSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phase 0 boot dataset (PLAYBOOK Section 11, Phase 0 step 7).
 * One estate (harbor-point, high_rise), one HQ admin, one estate admin,
 * one manager, one security officer, three residents across two units,
 * one stayer booking shell (occupancy with role shortlet_guest; the real
 * bookings table arrives with B5 in Phase 3, see DECISIONS.md).
 *
 * Module seeders (Phase 3+) are called from here; builders extend their own
 * module seeder class only.
 */
class DatabaseSeeder extends Seeder
{
    private const ESTATE_ROLES = [
        'estate_admin', 'estate_manager', 'accountant', 'facility',
        'security', 'resident', 'diaspora_owner', 'stayer',
    ];

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);

        // Platform role: HQ scope uses sentinel team id 0 (see DECISIONS.md).
        $registrar->setPermissionsTeamId(0);
        Role::findOrCreate('hq_admin', 'web');

        $plan = Plan::firstOrCreate(
            ['slug' => 'foundation'],
            ['name' => 'Foundation', 'features' => ['billing' => true]],
        );

        $estate = Estate::firstOrCreate(
            ['slug' => 'harbor-point'],
            [
                'name' => 'Harbor Point Residences',
                'type' => 'high_rise',
                'plan_id' => $plan->id,
                'status' => 'active',
                'settings' => ['currency' => 'NGN', 'timezone' => 'Africa/Lagos'],
            ],
        );

        // Estate-scoped roles (Spatie teams mode, team key = estate_id).
        $registrar->setPermissionsTeamId($estate->id);
        foreach (self::ESTATE_ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        // Seeded accounts share one password: SEED_PASSWORD from .env, or a random
        // one printed below. No credential is stored in the source.
        $password = (string) env('SEED_PASSWORD', '');
        if ($password === '') {
            $password = Str::password(16);
            $this->command?->warn("Seeded accounts use the password: {$password} (set SEED_PASSWORD in .env to fix it).");
        }

        $hqAdmin = $this->user('HQ Admin', 'hq@casaproos.test', $password);
        $registrar->setPermissionsTeamId(0);
        $hqAdmin->assignRole('hq_admin');
        $registrar->setPermissionsTeamId($estate->id);

        $admin = $this->member($estate, 'Adaeze Okafor', 'admin@harborpoint.test', $password, 'estate_admin');
        $manager = $this->member($estate, 'Tunde Bakare', 'manager@harborpoint.test', $password, 'estate_manager');
        $security = $this->member($estate, 'Ibrahim Musa', 'security@harborpoint.test', $password, 'security');

        $residentA = $this->member($estate, 'Chidinma Eze', 'resident1@harborpoint.test', $password, 'resident');
        $residentB = $this->member($estate, 'Femi Adeyemi', 'resident2@harborpoint.test', $password, 'resident');
        $residentC = $this->member($estate, 'Ngozi Obi', 'resident3@harborpoint.test', $password, 'resident');
        $stayer = $this->member($estate, 'Lola Shittu', 'stayer@harborpoint.test', $password, 'stayer');

        $tower = Building::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estate->id, 'name' => 'Tower A'],
            ['label' => 'A'],
        );

        $unit12A = $this->unit($estate->id, $tower->id, '12A', '12', '3br');
        $unit07B = $this->unit($estate->id, $tower->id, '7B', '7', '2br');

        $this->occupancy($estate->id, $unit12A->id, $residentA->id, 'owner');
        $this->occupancy($estate->id, $unit12A->id, $residentB->id, 'household_member');
        $this->occupancy($estate->id, $unit07B->id, $residentC->id, 'tenant', rent: [
            'rent_amount' => 850000000, // NGN 8,500,000 per annum, in kobo
            'rent_due_day' => 1,
            'rent_frequency' => 'annual',
        ]);

        // Stayer booking shell: a bounded shortlet_guest occupancy on 7B.
        UnitOccupancy::withoutEstateScope()->firstOrCreate(
            [
                'estate_id' => $estate->id,
                'unit_id' => $unit07B->id,
                'user_id' => $stayer->id,
                'role' => 'shortlet_guest',
            ],
            [
                'starts_at' => now()->addDay()->setTime(14, 0),
                'ends_at' => now()->addDays(4)->setTime(11, 0),
                'status' => 'active',
            ],
        );

        $registrar->setPermissionsTeamId(null);

        // Module seeders (Phase 3+). Additive and idempotent on the base above.
        $this->call([
            CoreSeeder::class,
            AutomationSeeder::class,
            IdentitySeeder::class,
            AccessSeeder::class,
            BadgeSeeder::class,
            WifiSeeder::class,
            BillingSeeder::class,
            UtilitiesSeeder::class,
            OpsSeeder::class,
            CommunitySeeder::class,
            AmenitySeeder::class,
            MessagingSeeder::class,
            ShortletSeeder::class,
            DepositsSeeder::class,
            DiasporaSeeder::class,
            ToursSeeder::class,
            PushSeeder::class,
            DeliverySeeder::class,
        ]);
    }

    private function user(string $name, string $email, string $password): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password, 'locale' => 'en'],
        );
    }

    private function member(Estate $estate, string $name, string $email, string $password, string $role): User
    {
        $user = $this->user($name, $email, $password);

        $estate->members()->syncWithoutDetaching([
            $user->id => ['role' => $role, 'status' => 'active'],
        ]);

        $user->assignRole($role);

        return $user;
    }

    private function unit(int $estateId, int $buildingId, string $label, string $floor, string $type): Unit
    {
        return Unit::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'building_id' => $buildingId, 'label' => $label],
            ['floor' => $floor, 'type' => $type],
        );
    }

    private function occupancy(int $estateId, int $unitId, int $userId, string $role, array $rent = []): UnitOccupancy
    {
        return UnitOccupancy::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'unit_id' => $unitId, 'user_id' => $userId, 'role' => $role],
            array_merge(['starts_at' => now()->subMonths(6), 'status' => 'active'], $rent),
        );
    }
}
