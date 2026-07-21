<?php

use App\Modules\Community\Models\Document;
use App\Modules\Core\Models\AuditLog;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M7 Community: document vault (community.md, checklist items 13, 14, 18).
 */

beforeEach(function () {
    $this->estate = b2_estate('community-docs-estate');
    $this->unitA = b2_unit($this->estate, 'A1');
    $this->unitB = b2_unit($this->estate, 'B1');
    b2_bind_tenant($this->estate);
});

it('Community issues a short-TTL signed URL to a unit doc for that unit occupant', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $occupantA = b2_member($this->estate, 'resident', $this->unitA);

    $id = $this->withToken(b2_token($manager))
        ->postJson('/api/v1/documents', ['data' => [
            'name' => 'Tenancy agreement.pdf', 'upload_token' => 'utok_1', 'scope' => 'unit', 'unit_id' => $this->unitA->id,
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->json('data.id');

    $signedUrl = $this->withToken(b2_token($occupantA))
        ->getJson('/api/v1/documents/'.$id, b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.scope', 'unit')
        ->assertJsonPath('data.id', $id)
        ->json('data.signed_url');

    expect($signedUrl)->toBeString()->toContain('signature');
});

it('Community denies another unit occupant a unit doc signed URL (IDOR 403)', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $occupantB = b2_member($this->estate, 'resident', $this->unitB);

    $doc = Document::create([
        'estate_id' => $this->estate->id, 'uploaded_by' => $manager->id, 'scope' => 'unit',
        'unit_id' => $this->unitA->id, 'name' => 'Private.pdf', 'stored_path' => 'utok_x',
    ]);

    $this->withToken(b2_token($occupantB))
        ->getJson('/api/v1/documents/'.$doc->id, b2_headers($this->estate))
        ->assertForbidden();
});

it('Community shows an estate-scope doc to any member', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unitB);

    $doc = Document::create([
        'estate_id' => $this->estate->id, 'uploaded_by' => $manager->id, 'scope' => 'estate',
        'name' => 'Bylaws.pdf', 'stored_path' => 'utok_estate',
    ]);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/documents/'.$doc->id, b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.scope', 'estate');
});

it('Community filters the unit doc list to the caller own units', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $occupantA = b2_member($this->estate, 'resident', $this->unitA);

    Document::create(['estate_id' => $this->estate->id, 'uploaded_by' => $manager->id, 'scope' => 'unit', 'unit_id' => $this->unitA->id, 'name' => 'A.pdf', 'stored_path' => 'a']);
    Document::create(['estate_id' => $this->estate->id, 'uploaded_by' => $manager->id, 'scope' => 'unit', 'unit_id' => $this->unitB->id, 'name' => 'B.pdf', 'stored_path' => 'b']);

    $this->withToken(b2_token($occupantA))
        ->getJson('/api/v1/documents?scope=unit', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'A.pdf');
});

it('Community audits a document delete', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $doc = Document::create([
        'estate_id' => $this->estate->id, 'uploaded_by' => $manager->id, 'scope' => 'estate', 'name' => 'Old.pdf', 'stored_path' => 'old',
    ]);

    $this->withToken(b2_token($manager))
        ->deleteJson('/api/v1/documents/'.$doc->id, [], b2_headers($this->estate))
        ->assertOk();

    expect(Document::withTrashed()->find($doc->id)->trashed())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'document.deleted')->exists())->toBeTrue();
});
