<?php

namespace App\Modules\Tours\Database\Seeders;

use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Tours\Models\TourPage;
use App\Modules\Tours\Models\TourRequest;
use App\Modules\Tours\Models\TourSlot;
use App\Modules\Tours\Models\TourUnitAvailability;
use App\Modules\Tours\Services\TourService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo data (B5.md): a published tour page, available slots, and one scheduled
 * request with a gate pre-clearance code. Idempotent.
 */
class ToursSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        TourPage::updateOrCreate(
            ['estate_id' => $estate->id],
            [
                'published' => true,
                'blurb' => 'Tour Harbor Point Residences: ocean-facing serviced apartments with 24/7 power and concierge.',
                'gallery' => [
                    ['url' => 'estates/'.$estate->id.'/tour/lobby.jpg', 'caption' => 'Lobby'],
                    ['url' => 'estates/'.$estate->id.'/tour/pool.jpg', 'caption' => 'Pool deck'],
                ],
                'amenities' => ['Pool', 'Gym', '24/7 power', 'Concierge'],
                'virtual_tours' => [
                    ['kind' => 'matterport', 'embed_url' => 'https://my.matterport.com/show/?m=demo'],
                ],
                'contact' => ['phone' => '+2348090000000', 'email' => 'lease@harborpoint.test'],
                'concierge_enabled' => true,
            ],
        );

        $unit = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '12A')->first();
        if ($unit) {
            TourUnitAvailability::updateOrCreate(
                ['estate_id' => $estate->id, 'unit_id' => $unit->id],
                ['available' => true, 'asking_rent_kobo' => 4_500_000_000, 'asking_period' => 'annual'],
            );
        }

        for ($i = 1; $i <= 3; $i++) {
            $date = Carbon::tomorrow()->addDays($i)->toDateString();
            TourSlot::updateOrCreate(
                ['estate_id' => $estate->id, 'date' => $date, 'window' => '10:00-11:00'],
                ['capacity' => 2, 'active' => true],
            );
        }

        // A scheduled request with a pre-clearance code.
        $existing = TourRequest::withoutEstateScope()
            ->where('estate_id', $estate->id)->where('email', 'tunde@example.com')->first();
        if (! $existing) {
            $service = app(TourService::class);
            $result = $service->createRequest($estate, [
                'name' => 'Tunde Bello',
                'email' => 'tunde@example.com',
                'phone' => '+2348021112222',
                'unit_id' => $unit?->id,
                'preferred_dates' => [Carbon::tomorrow()->addDay()->toDateString()],
                'message' => 'Looking to move in September.',
                'company_website' => '',
            ]);

            if (! $result['dropped']) {
                $request = TourRequest::withoutEstateScope()
                    ->where('estate_id', $estate->id)->where('reference', $result['reference'])->first();
                $service->schedule($request, [
                    'visit_date' => Carbon::tomorrow()->addDay()->toDateString(),
                    'visit_window' => '10:00-11:00',
                ]);
            }
        }
    }
}
