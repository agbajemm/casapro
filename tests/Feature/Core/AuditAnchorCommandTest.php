<?php

use App\Modules\Core\Console\AuditAnchorCommand;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Contracts\Console\Kernel;

beforeEach(function () {
    app(Kernel::class)->registerCommand(app(AuditAnchorCommand::class));
});

it('writes a daily anchor row capturing the last row of the day', function () {
    $writer = app(AuditWriter::class);
    $estate = makeEstate();
    $writer->write('a', estateId: $estate->id, payload: ['x' => 1]);
    $last = $writer->write('b', estateId: $estate->id, payload: ['x' => 2]);

    $today = now('Africa/Lagos')->toDateString();

    $this->artisan('audit:anchor', ['--date' => $today])->assertSuccessful();

    $anchor = AuditLog::where('action', 'audit.daily_anchor')->latest('id')->first();
    expect($anchor)->not->toBeNull()
        ->and($anchor->payload['last_row_id'])->toBe((int) $last->id)
        ->and($anchor->payload['last_row_hash'])->toBe($last->row_hash);
});

it('does nothing when the target day has no audit rows', function () {
    app(AuditWriter::class)->write('a', payload: ['x' => 1]);

    // Anchor a day far in the past with no rows.
    $this->artisan('audit:anchor', ['--date' => '2020-01-01'])->assertSuccessful();

    expect(AuditLog::where('action', 'audit.daily_anchor')->count())->toBe(0);
});
