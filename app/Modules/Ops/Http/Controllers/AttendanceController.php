<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Ops\Http\Requests\ClockRequest;
use App\Modules\Ops\Models\Shift;
use App\Modules\Ops\Models\ShiftAttendance;
use App\Modules\Ops\Support\GeofenceVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Attendance clock and reports (ops.md, checklist item 4). The geofence is verified
 * server-side; an out-of-perimeter point returns 422 fields.geofence yet still
 * records the attempt row for the attendance report. Role-gated (item 5).
 */
class AttendanceController extends ApiController
{
    use HandlesModuleAuth;

    public function clockIn(ClockRequest $request, int $shiftId, GeofenceVerifier $geofence): JsonResponse
    {
        return $this->clock($request, $shiftId, 'in', $geofence);
    }

    public function clockOut(ClockRequest $request, int $shiftId, GeofenceVerifier $geofence): JsonResponse
    {
        return $this->clock($request, $shiftId, 'out', $geofence);
    }

    private function clock(ClockRequest $request, int $shiftId, string $direction, GeofenceVerifier $geofence): JsonResponse
    {
        if (! $this->allows($request, 'clock', ShiftAttendance::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $shift = Shift::find($shiftId);

        if (! $shift) {
            return $this->error('not_found', 'Shift not found.', [], 404);
        }

        $data = $request->validated();
        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        // Server-side geofence verdict; the client-sent point is never trusted.
        $inside = $geofence->inside((int) $shift->estate_id, $lat, $lng);

        // Record the attempt regardless of the verdict (item 4).
        $attendance = ShiftAttendance::create([
            'estate_id' => $shift->estate_id,
            'shift_id' => $shift->id,
            'staff_id' => $shift->staff_id,
            'direction' => $direction,
            'recorded_at' => now(),
            'lat' => $lat,
            'lng' => $lng,
            'geofence_ok' => $inside,
            'qr_token' => $data['qr_token'] ?? null,
        ]);

        if (! $inside) {
            return $this->error(
                'validation_failed',
                'The recorded location is outside the estate perimeter.',
                ['geofence' => 'outside_perimeter'],
                422,
            );
        }

        $timeKey = $direction === 'in' ? 'clocked_in_at' : 'clocked_out_at';

        return $this->data([
            'attendance_id' => $attendance->id,
            $timeKey => $attendance->recorded_at?->toIso8601String(),
            'geofence_ok' => true,
        ], status: 201);
    }

    public function reports(Request $request): JsonResponse|StreamedResponse
    {
        if (! $this->allows($request, 'report', ShiftAttendance::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $rows = ShiftAttendance::query()
            ->when($request->filled('from'), fn ($q) => $q->where('recorded_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('recorded_at', '<=', $request->date('to')))
            ->when($request->filled('staff_id'), fn ($q) => $q->where('staff_id', $request->integer('staff_id')))
            ->orderByDesc('recorded_at')
            ->get();

        if ($request->string('format')->value() === 'csv') {
            return $this->csv($rows);
        }

        return $this->data($rows->map(fn (ShiftAttendance $a) => $this->present($a))->all());
    }

    private function present(ShiftAttendance $a): array
    {
        return [
            'id' => $a->id,
            'shift_id' => $a->shift_id,
            'staff_id' => $a->staff_id,
            'direction' => $a->direction,
            'recorded_at' => $a->recorded_at?->toIso8601String(),
            'geofence_ok' => (bool) $a->geofence_ok,
            'lat' => $a->lat,
            'lng' => $a->lng,
        ];
    }

    private function csv(\Illuminate\Support\Collection $rows): StreamedResponse
    {
        $filename = 'attendance-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'shift_id', 'staff_id', 'direction', 'recorded_at', 'geofence_ok', 'lat', 'lng']);
            foreach ($rows as $a) {
                fputcsv($out, [
                    $a->id,
                    $a->shift_id,
                    $a->staff_id,
                    $a->direction,
                    $a->recorded_at?->toIso8601String(),
                    $a->geofence_ok ? '1' : '0',
                    $a->lat,
                    $a->lng,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
