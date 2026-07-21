<?php

require_once __DIR__.'/../b5_helpers.php';

beforeEach(function () {
    $this->estate = b2_estate('b5-insp-estate');
    $this->unit = b2_unit($this->estate, '7B', 90);
    b2_bind_tenant($this->estate);
    $this->manager = b2_member($this->estate, 'estate_manager');
});

it('opens a Deposits inspection, adds room photos, completes, and degrades the AI report to 200 disabled', function () {
    // Open a move-out inspection.
    $id = $this->withToken(b2_token($this->manager))
        ->postJson('/api/v1/inspections', ['unit_id' => $this->unit->id, 'kind' => 'move_out'], b2_headers($this->estate))
        ->assertCreated()
        ->json('data.id');

    // Add room photos via upload tokens (private disk, captured_at server-side).
    $token = b5_upload_token($this->manager, $this->estate, 'inspection');
    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/inspections/{$id}/photos", [
            'room' => 'living_room', 'upload_tokens' => [$token], 'captured_at' => now()->toIso8601String(),
        ], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.added', 1);

    // Complete locks the set (timestamps become evidence-grade).
    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/inspections/{$id}/complete", [], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    // AI comparator degrades to HTTP 200 status disabled (never an error) with a
    // manual path when no ANTHROPIC_API_KEY is configured.
    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/inspections/{$id}/report", [], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'disabled')
        ->assertJsonPath('data.manual_path', 'Add deductions manually from the inspection photos.');
});

it('locks a completed Deposits inspection against new photos (409)', function () {
    $id = $this->withToken(b2_token($this->manager))
        ->postJson('/api/v1/inspections', ['unit_id' => $this->unit->id, 'kind' => 'move_in'], b2_headers($this->estate))
        ->json('data.id');

    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/inspections/{$id}/complete", [], b2_headers($this->estate))->assertOk();

    $token = b5_upload_token($this->manager, $this->estate, 'inspection');
    $this->withToken(b2_token($this->manager))
        ->postJson("/api/v1/inspections/{$id}/photos", [
            'room' => 'kitchen', 'upload_tokens' => [$token],
        ], b2_headers($this->estate))
        ->assertStatus(409);
});
