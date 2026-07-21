<?php

use App\Modules\Community\Models\MarketplaceListing;
use App\Modules\Community\Models\MarketplaceReport;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M7 Community: marketplace listings, report and moderation (community.md, item 16).
 */

beforeEach(function () {
    $this->estate = b2_estate('community-market-estate');
    $this->unit = b2_unit($this->estate, 'U1');
    b2_bind_tenant($this->estate);
});

it('Community lets a member list and browse the marketplace', function () {
    $seller = b2_member($this->estate, 'resident', $this->unit);

    $id = $this->withToken(b2_token($seller))
        ->postJson('/api/v1/marketplace', ['data' => [
            'title' => 'Treadmill', 'category' => 'fitness', 'price_kobo' => 15000000,
            'description' => '<p>Great condition</p>',
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->json('data.id');

    $this->withToken(b2_token($seller))
        ->getJson('/api/v1/marketplace', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $id);
});

it('Community neutralizes an XSS payload in a listing description', function () {
    $seller = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($seller))
        ->postJson('/api/v1/marketplace', ['data' => [
            'title' => 'Lamp', 'description' => '<script>alert(1)</script><p>Nice lamp</p>',
        ]], b2_headers($this->estate))
        ->assertCreated();

    $stored = MarketplaceListing::query()->first()->description;
    expect($stored)->not->toContain('<script>')->and($stored)->toContain('Nice lamp');
});

it('Community reports a listing into the moderation queue', function () {
    $seller = b2_member($this->estate, 'resident', $this->unit);
    $reporter = b2_member($this->estate, 'resident', b2_unit($this->estate, 'U2'));

    $listing = MarketplaceListing::create([
        'estate_id' => $this->estate->id, 'seller_id' => $seller->id, 'title' => 'Sketchy', 'status' => 'approved',
    ]);

    $this->withToken(b2_token($reporter))
        ->postJson('/api/v1/marketplace/'.$listing->id.'/report', ['data' => ['reason' => 'Scam']], b2_headers($this->estate))
        ->assertCreated();

    expect(MarketplaceReport::query()->where('listing_id', $listing->id)->count())->toBe(1)
        ->and(MarketplaceListing::query()->find($listing->id)->reports_count)->toBe(1);
});

it('Community hides a moderated listing from residents (list and detail)', function () {
    $seller = b2_member($this->estate, 'resident', $this->unit);
    $manager = b2_member($this->estate, 'estate_manager');
    $viewer = b2_member($this->estate, 'resident', b2_unit($this->estate, 'U2'));

    $listing = MarketplaceListing::create([
        'estate_id' => $this->estate->id, 'seller_id' => $seller->id, 'title' => 'Visible', 'status' => 'approved',
    ]);

    // Moderator hides it.
    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/marketplace/'.$listing->id.'/moderate', ['data' => ['action' => 'hide']], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'hidden');

    // A resident who is not the owner no longer sees it in the list...
    $this->withToken(b2_token($viewer))
        ->getJson('/api/v1/marketplace', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    // ...and cannot open its detail (404).
    $this->withToken(b2_token($viewer))
        ->getJson('/api/v1/marketplace/'.$listing->id, b2_headers($this->estate))
        ->assertNotFound();
});

it('Community lets the owner delete their listing', function () {
    $seller = b2_member($this->estate, 'resident', $this->unit);
    $listing = MarketplaceListing::create([
        'estate_id' => $this->estate->id, 'seller_id' => $seller->id, 'title' => 'Mine', 'status' => 'approved',
    ]);

    $this->withToken(b2_token($seller))
        ->deleteJson('/api/v1/marketplace/'.$listing->id, [], b2_headers($this->estate))
        ->assertOk();

    expect(MarketplaceListing::withTrashed()->find($listing->id)->trashed())->toBeTrue();
});
