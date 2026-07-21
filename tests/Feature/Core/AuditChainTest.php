<?php

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Services\AuditVerifier;
use App\Modules\Core\Services\AuditWriter;

it('writes a valid hash chain that audit:verify accepts', function () {
    $writer = app(AuditWriter::class);
    $estate = makeEstate();

    $writer->write('estate.onboarded', estateId: $estate->id, actorId: 1, payload: ['a' => 1]);
    $writer->write('role.granted', estateId: $estate->id, actorId: 1, payload: ['role' => 'accountant']);
    $writer->write('occupancy.closed', estateId: $estate->id, actorId: 2, payload: ['ends_at' => '2026-07-20']);

    $result = app(AuditVerifier::class)->verify();

    expect($result['ok'])->toBeTrue()->and($result['rows'])->toBe(3);
});

it('links each row to the previous row_hash', function () {
    $writer = app(AuditWriter::class);
    $writer->write('a', payload: ['x' => 1]);
    $writer->write('b', payload: ['x' => 2]);

    $rows = AuditLog::orderBy('id')->get();

    expect($rows[0]->prev_hash)->toBe(AuditWriter::GENESIS)
        ->and($rows[1]->prev_hash)->toBe($rows[0]->row_hash);
});

it('abuse: detects a tampered payload', function () {
    $writer = app(AuditWriter::class);
    $writer->write('a', payload: ['x' => 1]);
    $writer->write('b', payload: ['x' => 2]);

    // Tamper the stored payload without recomputing the hash.
    DB::table('audit_logs')->where('id', 1)->update(['payload' => json_encode(['x' => 999])]);

    $result = app(AuditVerifier::class)->verify();

    expect($result['ok'])->toBeFalse()->and($result['first_bad_id'])->toBe(1);
});

it('abuse: detects a tampered row_hash', function () {
    $writer = app(AuditWriter::class);
    $writer->write('a', payload: ['x' => 1]);
    $writer->write('b', payload: ['x' => 2]);

    DB::table('audit_logs')->where('id', 2)->update(['row_hash' => str_repeat('f', 64)]);

    $result = app(AuditVerifier::class)->verify();

    expect($result['ok'])->toBeFalse()->and($result['first_bad_id'])->toBe(2);
});
