<?php

namespace App\Modules\Utilities\Services;

use App\Modules\Core\Models\UploadToken;
use App\Modules\Utilities\Models\Meter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Two-step CSV reading import (utilities.md, SECURITY.md 8A.4). The client first
 * gets an upload_token from POST /uploads (scope meter_readings); this service
 * dry-run previews (nothing persists) and returns a batch_token, then commit
 * persists the valid rows. The uploaded file has already passed the MIME-sniff /
 * size pipeline behind the upload token.
 *
 * CSV columns: meter_serial or meter_number, value, read_at.
 */
class ReadingImportService
{
    private const BATCH_TTL = 900; // 15 minutes to commit a previewed batch.

    public function __construct(private ReadingService $readings) {}

    /**
     * @return array{batch_token:string, rows_total:int, rows_valid:int, rows_rejected:array<int,array{row:int,reason:string}>}
     */
    public function preview(int $estateId, string $uploadToken): array
    {
        $token = UploadToken::where('token', $uploadToken)->first();

        if (! $token || ! $token->isUsable('meter_readings')) {
            throw new RuntimeException('invalid_upload_token');
        }

        $rows = $this->readCsv($token->stored_path);

        $valid = [];
        $rejected = [];
        $line = 1; // header is row 0

        foreach ($rows as $row) {
            $line++;
            $serial = $row['meter_number'] ?? $row['meter_serial'] ?? null;
            $value = isset($row['value']) ? (float) $row['value'] : null;

            $meter = $serial
                ? Meter::where('estate_id', $estateId)
                    ->where(fn ($q) => $q->where('meter_number', $serial)->orWhere('serial', $serial))
                    ->first()
                : null;

            if (! $meter) {
                $rejected[] = ['row' => $line, 'reason' => 'unknown meter serial '.($serial ?? 'missing')];

                continue;
            }

            if ($value === null) {
                $rejected[] = ['row' => $line, 'reason' => 'missing value'];

                continue;
            }

            $last = $meter->readings()->orderByDesc('read_at')->first();
            if ($last && $value < (float) $last->value) {
                $rejected[] = ['row' => $line, 'reason' => 'value below last reading'];

                continue;
            }

            $valid[] = [
                'meter_id' => $meter->id,
                'value' => $value,
                'read_at' => $row['read_at'] ?? now()->toIso8601String(),
            ];
        }

        $batchToken = 'imp_'.Str::lower(Str::random(10));
        Cache::put($this->cacheKey($estateId, $batchToken), $valid, self::BATCH_TTL);

        return [
            'batch_token' => $batchToken,
            'rows_total' => count($rows),
            'rows_valid' => count($valid),
            'rows_rejected' => $rejected,
        ];
    }

    public function commit(int $estateId, string $batchToken): int
    {
        $key = $this->cacheKey($estateId, $batchToken);
        $valid = Cache::get($key);

        if ($valid === null) {
            throw new RuntimeException('unknown_or_expired_batch');
        }

        $created = 0;
        foreach ($valid as $row) {
            $meter = Meter::where('estate_id', $estateId)->find($row['meter_id']);
            if (! $meter) {
                continue;
            }

            $this->readings->record(
                $meter,
                (float) $row['value'],
                Carbon::parse($row['read_at']),
                source: 'import',
            );
            $created++;
        }

        Cache::forget($key);

        return $created;
    }

    /**
     * @return array<int, array<string,string>>
     */
    private function readCsv(?string $path): array
    {
        if (! $path || ! Storage::exists($path)) {
            throw new RuntimeException('upload_file_missing');
        }

        $contents = Storage::get($path);
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $contents));

        if (! $lines || count($lines) < 2) {
            return [];
        }

        $header = array_map(fn ($h) => Str::snake(trim($h)), str_getcsv(array_shift($lines)));
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line);
            $rows[] = array_combine($header, array_pad($cells, count($header), null));
        }

        return $rows;
    }

    private function cacheKey(int $estateId, string $batchToken): string
    {
        return "meter_import:{$estateId}:{$batchToken}";
    }
}
