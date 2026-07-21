<?php

use App\Modules\Ops\Models\OpsGeofence;
use App\Modules\Ops\Models\Shift;
use App\Modules\Ops\Models\ShiftAttendance;
use App\Modules\Ops\Models\StaffProfile;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M6 Operations: staff, shifts, and QR/geofence attendance (ops.md, items 4, 5).
 */

beforeEach(function () {
    $this->estate = b2_estate('ops-staff-estate');
    b2_bind_tenant($this->estate);

    // Estate perimeter for the server-side geofence check.
    OpsGeofence::create([
        'estate_id' => $this->estate->id, 'center_lat' => 6.4281, 'center_lng' => 3.4219, 'radius_m' => 300,
    ]);
});

it('Ops denies a resident the staff directory (role-gated)', function () {
    $resident = b2_member($this->estate, 'resident');

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/staff', b2_headers($this->estate))
        ->assertForbidden();
});

it('Ops lists staff for operations roles and creates a profile', function () {
    $facility = b2_member($this->estate, 'facility');

    $this->withToken(b2_token($facility))
        ->postJson('/api/v1/staff', ['data' => ['name' => 'Musa', 'role' => 'guard']], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.role', 'guard');

    $this->withToken(b2_token($facility))
        ->getJson('/api/v1/staff', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('Ops clocks a shift in within the geofence', function () {
    $security = b2_member($this->estate, 'security');
    $staff = StaffProfile::create(['estate_id' => $this->estate->id, 'name' => 'Musa', 'role' => 'guard']);
    $shift = Shift::create([
        'estate_id' => $this->estate->id, 'staff_id' => $staff->id,
        'starts_at' => now(), 'ends_at' => now()->addHours(8), 'qr_token' => 'shiftqr_1',
    ]);

    $this->withToken(b2_token($security))
        ->postJson('/api/v1/shifts/'.$shift->id.'/clock-in', ['data' => [
            'qr_token' => 'shiftqr_1', 'lat' => 6.4281, 'lng' => 3.4219,
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.geofence_ok', true)
        ->assertJsonStructure(['data' => ['attendance_id', 'clocked_in_at', 'geofence_ok']]);
});

it('Ops returns 422 for an out-of-perimeter clock-in yet records the attempt', function () {
    $security = b2_member($this->estate, 'security');
    $staff = StaffProfile::create(['estate_id' => $this->estate->id, 'name' => 'Musa', 'role' => 'guard']);
    $shift = Shift::create([
        'estate_id' => $this->estate->id, 'staff_id' => $staff->id,
        'starts_at' => now(), 'ends_at' => now()->addHours(8), 'qr_token' => 'shiftqr_1',
    ]);

    $this->withToken(b2_token($security))
        ->postJson('/api/v1/shifts/'.$shift->id.'/clock-in', ['data' => [
            'qr_token' => 'shiftqr_1', 'lat' => 6.9000, 'lng' => 3.9000,
        ]], b2_headers($this->estate))
        ->assertStatus(422)
        ->assertJsonPath('error.fields.geofence', 'outside_perimeter');

    // The out-of-perimeter attempt is still recorded for the attendance report.
    $attempt = ShiftAttendance::query()->where('shift_id', $shift->id)->first();
    expect($attempt)->not->toBeNull();
    expect((bool) $attempt->geofence_ok)->toBeFalse();
});

it('Ops returns an attendance report and a CSV export', function () {
    $security = b2_member($this->estate, 'security');
    $staff = StaffProfile::create(['estate_id' => $this->estate->id, 'name' => 'Musa', 'role' => 'guard']);
    $shift = Shift::create(['estate_id' => $this->estate->id, 'staff_id' => $staff->id, 'starts_at' => now(), 'ends_at' => now()->addHours(8)]);
    ShiftAttendance::create([
        'estate_id' => $this->estate->id, 'shift_id' => $shift->id, 'staff_id' => $staff->id,
        'direction' => 'in', 'recorded_at' => now(), 'geofence_ok' => true,
    ]);

    $this->withToken(b2_token($security))
        ->getJson('/api/v1/attendance/reports', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $csv = $this->withToken(b2_token($security))
        ->get('/api/v1/attendance/reports?format=csv', b2_headers($this->estate));
    $csv->assertOk();
    expect($csv->headers->get('content-type'))->toContain('text/csv');
});
