<?php

use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiNetwork;

require_once __DIR__.'/../b3_helpers.php';

/*
 * M9 WiFi: encrypted credentials, the Connectivity Card, audited step-up-gated
 * reveal, rotation, sanitized instructions (wifi.md, checklist b3.md).
 */

beforeEach(function () {
    $this->estate = b3_estate();
    $this->unit = b3_unit($this->estate, '12A');
    $this->resident = b3_member($this->estate, 'resident', $this->unit);
    $this->admin = b3_member($this->estate, 'estate_admin');
    b3_bind_tenant($this->estate);
});

function b3_network(int $estateId, string $scope, ?int $scopeId, string $ssid): WifiNetwork
{
    return WifiNetwork::create([
        'estate_id' => $estateId, 'scope' => $scope, 'scope_id' => $scopeId,
        'ssid' => $ssid, 'security_type' => 'WPA2', 'sharing_rule' => 'none',
    ]);
}

it('creates a network and credential with the password encrypted at rest, never echoed', function () {
    $create = $this->withToken(b3_token($this->admin))
        ->postJson('/api/v1/wifi-networks', [
            'scope' => 'unit', 'scope_id' => $this->unit->id, 'ssid' => 'HarborB-12A', 'security_type' => 'WPA2',
            'instructions' => '<p>Join <b>HarborB-12A</b></p>',
        ], b3_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.has_password', false);
    $networkId = $create->json('data.id');

    $cred = $this->withToken(b3_token($this->admin))
        ->postJson("/api/v1/wifi-networks/{$networkId}/credentials", ['password' => 'coral-canopy-19'], b3_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.has_password', true);

    // Never returns the plaintext; stored ciphertext is not the plaintext.
    expect($cred->json('data'))->not->toHaveKey('password');
    $raw = DB::table('wifi_credentials')->where('id', $cred->json('data.id'))->value('password');
    expect($raw)->not->toBe('coral-canopy-19')
        ->and(WifiCredential::find($cred->json('data.id'))->password)->toBe('coral-canopy-19');
});

it('strips scripts from rich-text instructions on write', function () {
    $create = $this->withToken(b3_token($this->admin))
        ->postJson('/api/v1/wifi-networks', [
            'scope' => 'estate', 'ssid' => 'Guest', 'security_type' => 'WPA2',
            'instructions' => '<p>Hello</p><script>alert(1)</script>',
        ], b3_headers($this->estate))
        ->assertCreated();

    expect($create->json('data.instructions_html'))->not->toContain('<script>')
        ->and($create->json('data.instructions_html'))->toContain('<p>Hello</p>');
});

it('returns the Connectivity Card with a wifi qr and no plaintext password', function () {
    $network = b3_network($this->estate->id, 'unit', $this->unit->id, 'HarborB-12A');
    WifiCredential::create(['estate_id' => $this->estate->id, 'network_id' => $network->id, 'version' => 1, 'password' => 'secret-pass-1', 'status' => 'active']);

    $resp = $this->withToken(b3_token($this->resident))
        ->getJson('/api/v1/me/wifi-cards')
        ->assertOk();

    $card = collect($resp->json('data'))->firstWhere('network_id', $network->id);
    expect($card)->not->toBeNull()
        ->and($card['has_password'])->toBeTrue()
        ->and($card['wifi_qr'])->toBe('WIFI:T:WPA;S:HarborB-12A;P:;;')
        ->and($card)->not->toHaveKey('password');
});

it('reveals an own-unit credential without step-up and writes an audit view row', function () {
    $network = b3_network($this->estate->id, 'unit', $this->unit->id, 'HarborB-12A');
    $cred = WifiCredential::create(['estate_id' => $this->estate->id, 'network_id' => $network->id, 'version' => 1, 'password' => 'coral-canopy-19', 'status' => 'active']);

    $this->withToken(b3_token($this->resident))
        ->postJson("/api/v1/wifi-credentials/{$cred->id}/reveal", [], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.password', 'coral-canopy-19')
        ->assertJsonPath('data.wifi_qr_full', 'WIFI:T:WPA;S:HarborB-12A;P:coral-canopy-19;;');

    $this->assertDatabaseHas('wifi_credential_views', ['credential_id' => $cred->id, 'viewer_id' => $this->resident->id, 'stepped_up' => false]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'wifi.credential_revealed']);
});

it('abuse: reveal beyond own unit requires step-up (403 then 200)', function () {
    $network = b3_network($this->estate->id, 'estate', null, 'Estate-Wide');
    $cred = WifiCredential::create(['estate_id' => $this->estate->id, 'network_id' => $network->id, 'version' => 1, 'password' => 'estate-secret', 'status' => 'active']);

    $this->withToken(b3_token($this->resident, steppedUp: false))
        ->postJson("/api/v1/wifi-credentials/{$cred->id}/reveal", [], b3_headers($this->estate))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');

    $this->withToken(b3_token($this->resident, steppedUp: true))
        ->postJson("/api/v1/wifi-credentials/{$cred->id}/reveal", [], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.password', 'estate-secret');

    $this->assertDatabaseHas('wifi_credential_views', ['credential_id' => $cred->id, 'stepped_up' => true]);
});

it('rejects reveal on an expired credential with 409', function () {
    $network = b3_network($this->estate->id, 'unit', $this->unit->id, 'HarborB-12A');
    $cred = WifiCredential::create([
        'estate_id' => $this->estate->id, 'network_id' => $network->id, 'version' => 1,
        'password' => 'gone', 'status' => 'expired', 'expires_at' => now()->subDay(),
    ]);

    $this->withToken(b3_token($this->resident))
        ->postJson("/api/v1/wifi-credentials/{$cred->id}/reveal", [], b3_headers($this->estate))
        ->assertStatus(409);
});

it('rotates a network issuing a new version and retiring the prior', function () {
    $network = b3_network($this->estate->id, 'estate', null, 'Estate-Wide');
    WifiCredential::create(['estate_id' => $this->estate->id, 'network_id' => $network->id, 'version' => 1, 'password' => 'old-pass-11', 'status' => 'active']);

    $this->withToken(b3_token($this->admin))
        ->postJson("/api/v1/wifi-networks/{$network->id}/rotate", ['password' => 'new-pass-22'], b3_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.new_credential.version', 2)
        ->assertJsonPath('data.previous_credential.status', 'retired');

    expect(WifiCredential::where('network_id', $network->id)->where('status', 'active')->count())->toBe(1);
});

it('gates the reveal audit list to management', function () {
    $this->withToken(b3_token($this->admin))
        ->getJson('/api/v1/wifi-credential-views', b3_headers($this->estate))
        ->assertOk();

    $this->withToken(b3_token($this->resident))
        ->getJson('/api/v1/wifi-credential-views', b3_headers($this->estate))
        ->assertForbidden();
});
