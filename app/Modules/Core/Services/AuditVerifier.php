<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AuditLog;

/**
 * Walks the audit chain in id order and verifies each row_hash and each link
 * (SECURITY.md Section 11). Returns a result naming the first broken row and the
 * nature of the break. The audit:verify command is a thin wrapper over this.
 */
class AuditVerifier
{
    public function __construct(private AuditWriter $writer) {}

    /**
     * @return array{ok:bool, rows:int, first_bad_id:?int, reason:?string}
     */
    public function verify(?string $from = null, ?string $to = null, ?int $estateId = null): array
    {
        $query = AuditLog::query()->orderBy('id');

        if ($from) {
            $query->where('created_at', '>=', $from);
        }
        if ($to) {
            $query->where('created_at', '<=', $to);
        }
        if ($estateId !== null) {
            $query->where('estate_id', $estateId);
        }

        $expectedPrev = null; // null means "accept whatever the first row links to"
        $count = 0;

        foreach ($query->cursor() as $row) {
            $count++;

            $recomputed = $this->writer->recompute($row);

            if (! hash_equals($row->row_hash, $recomputed)) {
                return $this->fail($count, $row->id, 'mutated payload or hash mismatch');
            }

            if ($expectedPrev !== null && ! hash_equals($expectedPrev, $row->prev_hash)) {
                return $this->fail($count, $row->id, 'broken link (prev_hash does not chain)');
            }

            $expectedPrev = $row->row_hash;
        }

        return ['ok' => true, 'rows' => $count, 'first_bad_id' => null, 'reason' => null];
    }

    private function fail(int $rows, int $id, string $reason): array
    {
        return ['ok' => false, 'rows' => $rows, 'first_bad_id' => $id, 'reason' => $reason];
    }
}
