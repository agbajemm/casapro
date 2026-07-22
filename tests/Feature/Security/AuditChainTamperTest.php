<?php

use App\Modules\Core\Services\AuditWriter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
 * Q4 penetration wave, pass 1, task 9 (SECURITY.md 11).
 *
 * audit_logs is an append-only hash chain. Mutating a row's payload or its stored
 * row_hash, or deleting a row, must break `php artisan audit:verify` (non-zero
 * exit, first broken row id named). This is the tamper-evidence proof, driven
 * through the actual console command Q4 is required to exercise.
 */

function seedAuditChain(): void
{
    $writer = app(AuditWriter::class);
    $writer->write('payment.refunded', actorId: 10, subjectType: 'payment', subjectId: 100, payload: ['amount' => 5000]);
    $writer->write('wifi.credential_revealed', actorId: 11, subjectType: 'wifi', subjectId: 200, payload: ['own_unit' => true]);
    $writer->write('role.granted', actorId: 12, subjectType: 'user', subjectId: 300, payload: ['role' => 'accountant']);
}

it('verifies a clean chain (audit:verify exits 0)', function () {
    seedAuditChain();

    $exit = Artisan::call('audit:verify');

    expect($exit)->toBe(0)
        ->and(Artisan::output())->toContain('OK');
});

it('detects a mutated payload: audit:verify fails and names the broken row', function () {
    seedAuditChain();

    // Tamper: rewrite a row's payload directly (bypassing AuditWriter), leaving
    // its stored row_hash stale. This is the "insider edits the ledger" case.
    DB::table('audit_logs')->where('id', 2)->update(['payload' => json_encode(['own_unit' => false, 'tampered' => true])]);

    $exit = Artisan::call('audit:verify');

    expect($exit)->not->toBe(0)
        ->and(Artisan::output())->toContain('2');
});

it('detects a mutated row_hash: audit:verify fails', function () {
    seedAuditChain();

    DB::table('audit_logs')->where('id', 1)->update(['row_hash' => str_repeat('f', 64)]);

    $exit = Artisan::call('audit:verify');

    expect($exit)->not->toBe(0);
});

it('detects a deleted (truncated) row: chain linkage breaks', function () {
    seedAuditChain();

    // Delete a middle row. The next row's prev_hash no longer links.
    DB::table('audit_logs')->where('id', 2)->delete();

    $exit = Artisan::call('audit:verify');

    expect($exit)->not->toBe(0);
});
