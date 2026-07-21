<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * The single writer for the append-only, hash-chained audit trail
 * (SECURITY.md Section 11). No other code inserts into audit_logs.
 *
 * row_hash = sha256(prev_hash + canonical_json(payload_core)) where payload_core
 * is a deterministic serialization of the row identity fields. Writes serialize
 * under a row-locked transaction so the chain never forks.
 */
class AuditWriter
{
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * @param  array<string,mixed>  $payload
     */
    public function write(
        string $action,
        ?int $estateId = null,
        ?int $actorId = null,
        string $actorKind = 'user',
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $payload = [],
        ?int $onBehalfOf = null,
    ): AuditLog {
        return DB::transaction(function () use (
            $action, $estateId, $actorId, $actorKind, $subjectType, $subjectId, $payload, $onBehalfOf
        ) {
            $previous = AuditLog::query()->lockForUpdate()->orderByDesc('id')->first();

            $prevHash = $previous?->row_hash ?? self::GENESIS;
            $id = ($previous?->id ?? 0) + 1;
            $createdAt = now();

            $core = [
                'id' => $id,
                'estate_id' => $estateId,
                'action' => $action,
                'actor_id' => $actorId,
                'actor_kind' => $actorKind,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'payload' => $payload,
                'created_at' => $createdAt->toIso8601String(),
            ];

            $rowHash = hash('sha256', $prevHash.self::canonicalJson($core));

            return AuditLog::create([
                'id' => $id,
                'estate_id' => $estateId,
                'action' => $action,
                'actor_id' => $actorId,
                'actor_kind' => $actorKind,
                'on_behalf_of' => $onBehalfOf,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'payload' => $payload,
                'prev_hash' => $prevHash,
                'row_hash' => $rowHash,
                'created_at' => $createdAt,
            ]);
        });
    }

    /**
     * Recompute the row_hash for a stored row from its own fields. Used by the
     * verify command to detect tampering.
     */
    public function recompute(AuditLog $row): string
    {
        $core = [
            'id' => (int) $row->id,
            'estate_id' => $row->estate_id !== null ? (int) $row->estate_id : null,
            'action' => $row->action,
            'actor_id' => $row->actor_id !== null ? (int) $row->actor_id : null,
            'actor_kind' => $row->actor_kind,
            'subject_type' => $row->subject_type,
            'subject_id' => $row->subject_id !== null ? (int) $row->subject_id : null,
            'payload' => $row->payload ?? [],
            'created_at' => $row->created_at->toIso8601String(),
        ];

        return hash('sha256', $row->prev_hash.self::canonicalJson($core));
    }

    /**
     * Canonical JSON: recursively sorted keys, no whitespace, UTF-8, integers
     * preserved. json_encode with sorted arrays gives a stable byte string.
     */
    public static function canonicalJson(mixed $value): string
    {
        return json_encode(
            self::sortRecursive($value),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }

    private static function sortRecursive(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $isList = array_is_list($value);
        $value = array_map([self::class, 'sortRecursive'], $value);

        if (! $isList) {
            ksort($value);
        }

        return $value;
    }
}
