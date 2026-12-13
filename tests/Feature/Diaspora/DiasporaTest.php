<?php

use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Ops\Models\Ticket;

require_once __DIR__.'/../b5_helpers.php';

beforeEach(function () {
    $this->estate = b2_estate('b5-dia-estate');
    $this->unit = b2_unit($this->estate, '12A', 120);
    b2_bind_tenant($this->estate);
    $this->owner = b5_owner($this->estate, $this->unit);

    $this->report = OwnerReport::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'owner_user_id' => $this->owner->id,
        'period' => '2026-06', 'verdict_state' => 'green', 'headline' => 'All settled.',
        'verdict_line' => 'Fully occupied, paid up, well kept.',
        'kpi_strip' => [
            ['label' => 'Service charge', 'value_kobo' => 12_000_000, 'display' => 'Paid', 'tone' => 'positive'],
        ],
        'narrative' => 'A quiet month.', 'needs_attention' => [],
        'fx' => ['base' => 'NGN', 'quote' => 'USD', 'rate' => 1600.0, 'rate_stamped_at' => now()->toIso8601String()],
        'generated_by' => 'system', 'label' => 'Monthly owner report',
        'delivery' => ['in_app' => true, 'email' => true, 'parity' => 'identical'],
        'issued_at' => now(),
    ]);
});

it('renders the Diaspora owner dashboard for an owned unit', function () {
    $this->withToken(b2_token($this->owner))
        ->getJson("/api/v1/owner/units/{$this->unit->id}/dashboard", b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.unit.id', $this->unit->id)
        ->assertJsonPath('data.latest_report.verdict', 'green');
});

it('lists a REAL B4 Ops open ticket on the owner dashboard (UnitTickets seam)', function () {
    $ticket = Ticket::withoutEstateScope()->create([
        'estate_id' => $this->estate->id,
        'reference' => 'TKT-000777',
        'reported_by' => $this->owner->id,
        'unit_id' => $this->unit->id,
        'category' => 'plumbing',
        'priority' => 'high',
        'title' => 'Kitchen tap leaking',
        'status' => 'open',
        'photos' => ['estates/x/ops/a.jpg', 'estates/x/ops/b.jpg'],
    ]);

    $this->withToken(b2_token($this->owner))
        ->getJson("/api/v1/owner/units/{$this->unit->id}/dashboard", b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.open_tickets.0.id', $ticket->id)
        ->assertJsonPath('data.open_tickets.0.title', 'Kitchen tap leaking')
        ->assertJsonPath('data.open_tickets.0.status', 'open')
        ->assertJsonPath('data.open_tickets.0.photo_count', 2);
});

it('renders a Diaspora owner report with a rate-stamped USD projection', function () {
    // NGN default: kobo figure present.
    $this->withToken(b2_token($this->owner))
        ->getJson("/api/v1/owner/reports/{$this->report->id}", b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.verdict.state', 'green')
        ->assertJsonPath('data.kpi_strip.0.value_kobo', 12_000_000)
        ->assertJsonPath('data.fx.rate', 1600);

    // USD toggle: projection uses the stamped rate. 12,000,000 kobo = 120,000 NGN / 1600 = 75.00.
    $this->withToken(b2_token($this->owner))
        ->getJson("/api/v1/owner/reports/{$this->report->id}?currency=usd", b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.currency', 'USD')
        ->assertJsonPath('data.kpi_strip.0.value_usd', '75.00');
});

it('403s a Diaspora owner reading a unit they do not own (abuse, IDOR)', function () {
    $otherUnit = b2_unit($this->estate, '9C', 100);
    $stranger = b5_owner($this->estate, $otherUnit);

    $this->withToken(b2_token($stranger))
        ->getJson("/api/v1/owner/units/{$this->unit->id}/dashboard", b2_headers($this->estate))
        ->assertForbidden();

    $this->withToken(b2_token($stranger))
        ->getJson("/api/v1/owner/reports/{$this->report->id}", b2_headers($this->estate))
        ->assertForbidden();
});

it('403s cross-tenant Diaspora access', function () {
    $other = b2_estate('other-dia-estate');

    $this->withToken(b2_token($this->owner))
        ->getJson('/api/v1/owner/units', b2_headers($other))
        ->assertForbidden();
});
