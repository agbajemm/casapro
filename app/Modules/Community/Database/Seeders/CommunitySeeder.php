<?php

namespace App\Modules\Community\Database\Seeders;

use App\Models\User;
use App\Modules\Community\Models\Announcement;
use App\Modules\Community\Models\Broadcast;
use App\Modules\Community\Models\BroadcastDelivery;
use App\Modules\Community\Models\Document;
use App\Modules\Community\Models\MarketplaceListing;
use App\Modules\Community\Models\MarketplaceReport;
use App\Modules\Community\Models\Poll;
use App\Modules\Community\Models\PollOption;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Idempotent M7 Community demo data (firstOrCreate/updateOrCreate). No-ops when no
 * estate exists, so it is safe to run standalone. Not registered in the shared
 * DatabaseSeeder (see REQUESTS): the parent wires it. Seeds a sent broadcast with
 * deliveries, an announcement, an active poll and a certified poll, a marketplace
 * listing plus a reported one, and vault documents at both estate and unit scope.
 */
class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::query()->orderBy('id')->first();

        if (! $estate) {
            return; // Nothing to anchor community data to.
        }

        app(TenantContext::class)->set($estate);

        $unit = $this->anchorUnit($estate->id);
        $manager = $this->anchorManager($estate);

        $this->seedBroadcast($estate->id, $manager?->id);
        $this->seedAnnouncement($estate->id, $manager?->id);
        $this->seedActivePoll($estate->id, $manager?->id);
        $this->seedCertifiedPoll($estate->id, $manager?->id);
        $this->seedMarketplace($estate->id, $manager?->id);
        $this->seedDocuments($estate->id, $unit?->id, $manager?->id);
    }

    private function anchorUnit(int $estateId): ?Unit
    {
        $building = Building::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'name' => 'Community Tower'],
            ['label' => 'C'],
        );

        return Unit::withoutEstateScope()->firstOrCreate(
            ['estate_id' => $estateId, 'building_id' => $building->id, 'label' => 'COM-1'],
            ['type' => '3br', 'sqm' => 120],
        );
    }

    private function anchorManager(Estate $estate): ?User
    {
        $existing = $estate->members()->wherePivot('status', 'active')->first();

        if ($existing) {
            return $existing;
        }

        $user = User::firstOrCreate(
            ['email' => 'community-manager@casapro.seed'],
            ['name' => 'Community Manager', 'password' => 'seeded-password-hash', 'locale' => 'en'],
        );

        $estate->members()->syncWithoutDetaching([$user->id => ['role' => 'estate_manager', 'status' => 'active']]);

        return $user;
    }

    private function seedBroadcast(int $estateId, ?int $managerId): void
    {
        $broadcast = Broadcast::updateOrCreate(
            ['estate_id' => $estateId, 'title' => 'Water maintenance this weekend'],
            [
                'created_by' => $managerId,
                'body' => '<p>Water supply will be interrupted on Saturday from 8am to 12pm.</p>',
                'segment' => ['roles' => ['owner', 'tenant']],
                'status' => 'sent',
                'recipient_count' => 2,
                'sent_at' => now()->subDay(),
                'sent_by' => $managerId,
            ],
        );

        foreach (['in_app', 'email'] as $channel) {
            BroadcastDelivery::updateOrCreate(
                ['broadcast_id' => $broadcast->id, 'user_id' => $managerId, 'channel' => $channel],
                ['estate_id' => $estateId, 'status' => 'sent'],
            );
        }
    }

    private function seedAnnouncement(int $estateId, ?int $managerId): void
    {
        Announcement::updateOrCreate(
            ['estate_id' => $estateId, 'title' => 'Welcome to the resident portal'],
            [
                'posted_by' => $managerId,
                'body' => '<p>Find estate notices, polls and the marketplace all in one place.</p>',
                'pinned' => true,
                'published_at' => now()->subDays(2),
            ],
        );
    }

    private function seedActivePoll(int $estateId, ?int $managerId): void
    {
        $poll = Poll::updateOrCreate(
            ['estate_id' => $estateId, 'question' => 'Approve the 2027 service charge budget?'],
            [
                'created_by' => $managerId,
                'mode' => 'one_per_unit',
                'anonymous' => true,
                'status' => 'open',
                'closes_at' => now()->addWeek(),
            ],
        );

        foreach (['Approve', 'Reject'] as $i => $label) {
            PollOption::updateOrCreate(
                ['estate_id' => $estateId, 'poll_id' => $poll->id, 'label' => $label],
                ['position' => $i, 'votes_count' => 0],
            );
        }
    }

    private function seedCertifiedPoll(int $estateId, ?int $managerId): void
    {
        $poll = Poll::updateOrCreate(
            ['estate_id' => $estateId, 'question' => 'Elect the 2026 residents committee chair?'],
            [
                'created_by' => $managerId,
                'mode' => 'one_per_person',
                'anonymous' => false,
                'status' => 'certified',
                'closes_at' => now()->subWeek(),
                'certified_by' => $managerId,
                'certified_at' => now()->subDays(5),
                'results_snapshot' => [
                    ['option_id' => 0, 'label' => 'Candidate A', 'votes' => 34],
                    ['option_id' => 0, 'label' => 'Candidate B', 'votes' => 21],
                ],
            ],
        );

        foreach (['Candidate A', 'Candidate B'] as $i => $label) {
            PollOption::updateOrCreate(
                ['estate_id' => $estateId, 'poll_id' => $poll->id, 'label' => $label],
                ['position' => $i, 'votes_count' => $i === 0 ? 34 : 21],
            );
        }
    }

    private function seedMarketplace(int $estateId, ?int $sellerId): void
    {
        MarketplaceListing::updateOrCreate(
            ['estate_id' => $estateId, 'title' => 'Barely used treadmill'],
            [
                'seller_id' => $sellerId,
                'category' => 'fitness',
                'description' => '<p>Great condition, selling due to relocation.</p>',
                'price_kobo' => 15_000_000,
                'status' => 'approved',
                'reports_count' => 0,
            ],
        );

        $reported = MarketplaceListing::updateOrCreate(
            ['estate_id' => $estateId, 'title' => 'Miracle cure tonic'],
            [
                'seller_id' => $sellerId,
                'category' => 'other',
                'description' => '<p>Suspicious listing pending moderation.</p>',
                'price_kobo' => 500_000,
                'status' => 'approved',
                'reports_count' => 1,
            ],
        );

        MarketplaceReport::updateOrCreate(
            ['estate_id' => $estateId, 'listing_id' => $reported->id, 'reporter_id' => $sellerId],
            ['reason' => 'Looks like a scam.', 'status' => 'open'],
        );
    }

    private function seedDocuments(int $estateId, ?int $unitId, ?int $managerId): void
    {
        Document::updateOrCreate(
            ['estate_id' => $estateId, 'scope' => 'estate', 'name' => 'Estate bylaws 2026.pdf'],
            ['uploaded_by' => $managerId, 'stored_path' => 'utok_seed_bylaws', 'mime' => 'application/pdf', 'size_bytes' => 240_000],
        );

        if ($unitId) {
            Document::updateOrCreate(
                ['estate_id' => $estateId, 'scope' => 'unit', 'unit_id' => $unitId, 'name' => 'Tenancy agreement 2026.pdf'],
                ['uploaded_by' => $managerId, 'stored_path' => 'utok_seed_tenancy', 'mime' => 'application/pdf', 'size_bytes' => 180_000],
            );
        }
    }
}
