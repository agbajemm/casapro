<?php

use App\Models\User;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\Plan;
use App\Modules\Deliveries\Database\Seeders\DeliverySeeder;
use App\Modules\Deliveries\Models\CourierFlag;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\SavedVendor;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/*
 * DeliverySeeder idempotency (build order Seeds). Rebuilds the harbor-point base the
 * seeder keys off, then runs it twice and asserts a stable, mixed-state dataset.
 */

function harborBase(): Estate
{
    $plan = Plan::firstOrCreate(['slug' => 'foundation'], ['name' => 'Foundation', 'features' => ['ai' => true], 'ai_daily_token_budget' => 2000000]);
    $estate = Estate::firstOrCreate(['slug' => 'harbor-point'], [
        'name' => 'Harbor Point Residences', 'type' => 'high_rise', 'plan_id' => $plan->id, 'status' => 'active',
    ]);

    $registrar = app(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId($estate->id);
    foreach (['estate_admin', 'estate_manager', 'security', 'resident'] as $role) {
        Role::findOrCreate($role, 'web');
    }

    $tower = Building::withoutEstateScope()->firstOrCreate(['estate_id' => $estate->id, 'name' => 'Tower A'], ['label' => 'A']);
    $u12A = Unit::withoutEstateScope()->firstOrCreate(['estate_id' => $estate->id, 'building_id' => $tower->id, 'label' => '12A'], ['type' => '3br']);
    $u07B = Unit::withoutEstateScope()->firstOrCreate(['estate_id' => $estate->id, 'building_id' => $tower->id, 'label' => '7B'], ['type' => '2br']);

    $mk = function (string $name, string $email, string $role, ?Unit $unit) use ($estate, $registrar) {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'secretpass123', 'locale' => 'en']);
        $estate->members()->syncWithoutDetaching([$user->id => ['role' => $role, 'status' => 'active']]);
        $registrar->setPermissionsTeamId($estate->id);
        $user->assignRole($role);
        if ($unit) {
            UnitOccupancy::withoutEstateScope()->firstOrCreate(
                ['estate_id' => $estate->id, 'unit_id' => $unit->id, 'user_id' => $user->id, 'role' => 'owner'],
                ['status' => 'active', 'starts_at' => now()->subMonths(6)],
            );
        }

        return $user;
    };

    $mk('Chidinma Eze', 'resident1@harborpoint.test', 'resident', $u12A);
    $mk('Ngozi Obi', 'resident3@harborpoint.test', 'resident', $u07B);
    $mk('Ibrahim Musa', 'security@harborpoint.test', 'security', null);

    return $estate;
}

it('seeds a mixed-state delivery dataset, idempotently', function () {
    $estate = harborBase();

    (new DeliverySeeder)->run();
    (new DeliverySeeder)->run();

    $deliveries = Delivery::withoutEstateScope()->where('estate_id', $estate->id)->get();

    expect($deliveries)->toHaveCount(4)
        ->and($deliveries->pluck('status')->unique()->sort()->values()->all())
        ->toEqual(['collected', 'expected', 'in_custody']);

    // An expected delivery carries a real minted delivery code.
    expect($deliveries->firstWhere('vendor', 'Chowdeck')->access_code_id)->not->toBeNull();

    // An aging item sitting past three days.
    expect($deliveries->firstWhere('vendor', 'Jumia')->custody_at->lt(now()->subDays(3)))->toBeTrue();

    // A collected delivery with proof and a full trail.
    $collected = $deliveries->firstWhere('vendor', 'Amazon');
    expect($collected->proof_photo_path)->not->toBeNull()
        ->and($collected->events()->count())->toBe(4);

    expect(SavedVendor::count())->toBe(1);
    expect(CourierFlag::withoutEstateScope()->where('estate_id', $estate->id)->count())->toBe(1);
});
