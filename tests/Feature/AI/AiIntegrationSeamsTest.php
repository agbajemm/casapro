<?php

use App\Modules\AI\Contracts\Stubs\InspectionReportsStub;
use App\Modules\AI\Messaging\CatchUpSummarizerService;
use App\Modules\AI\Messaging\ReportTriageService;
use App\Modules\Core\Automation\ScheduleRegistrar;
use App\Modules\Messaging\Contracts\CatchUpSummarizer;
use App\Modules\Messaging\Contracts\ReportTriage;
use Illuminate\Console\Scheduling\Schedule;

// Guarded helpers (shared across AI test files, function_exists-safe).
if (! function_exists('aiEnable')) {
    function aiEnable(): void
    {
        config()->set('ai.key', 'test-key');
        config()->set('ai.batch.enabled', false);
    }
}
if (! function_exists('aiFakeTransport')) {
    function aiFakeTransport(): \App\Modules\AI\Support\FakeMessagesTransport
    {
        $fake = new \App\Modules\AI\Support\FakeMessagesTransport;
        app()->instance(\App\Modules\AI\Support\MessagesTransport::class, $fake);

        return $fake;
    }
}

/* B8 seam bindings: B6 binds the real fast-tier services over B8's disabled stubs. */

it('binds B6 real implementations over B8 messaging stubs', function () {
    expect(app(CatchUpSummarizer::class))->toBeInstanceOf(CatchUpSummarizerService::class);
    expect(app(ReportTriage::class))->toBeInstanceOf(ReportTriageService::class);
});

it('keeps the catch-up ai_disabled degradation identical with no key', function () {
    config()->set('ai.key', null);
    $estate = makeEstate();
    bindTenant($estate);

    $result = app(CatchUpSummarizer::class)->summarize(1, [
        ['sender' => 'Ada', 'body' => 'Pool closed Sunday', 'at' => '2026-07-20T10:00:00Z'],
    ]);

    expect($result['status'])->toBe('ai_disabled');
    expect($result['message'])->toBe('Catch me up needs CasaPro Intelligence. Scroll up to read what you missed.');
});

it('returns ai_disabled report triage with no key', function () {
    config()->set('ai.key', null);
    $estate = makeEstate();
    bindTenant($estate);

    expect(app(ReportTriage::class)->classify('spammy text', 'spam')['status'])->toBe('ai_disabled');
});

it('summarizes a channel and caches on the channel + message range', function () {
    aiEnable();
    $fake = aiFakeTransport()->queueText('Pool is closed Sunday for maintenance.');

    $estate = makeEstate();
    bindTenant($estate);

    $messages = [
        ['sender' => 'Ada', 'body' => 'Heads up, pool closed Sunday', 'at' => '2026-07-20T10:00:00Z'],
        ['sender' => 'Femi', 'body' => 'Thanks for the notice', 'at' => '2026-07-20T10:05:00Z'],
    ];

    $first = app(CatchUpSummarizer::class)->summarize(7, $messages);
    $second = app(CatchUpSummarizer::class)->summarize(7, $messages);

    expect($first['status'])->toBe('ready');
    expect($first['summary'])->toContain('Pool is closed Sunday');
    // Same channel + range: served from ai_cache, so no second provider call.
    expect($fake->sent)->toHaveCount(1);
    expect($second['summary'])->toBe($first['summary']);
});

it('classifies a reported message through the batch dispatcher', function () {
    aiEnable();
    aiFakeTransport()->queueText('{"category":"harassment","severity":"high"}');

    $estate = makeEstate();
    bindTenant($estate);

    $result = app(ReportTriage::class)->classify('you are terrible', 'harassment');

    expect($result['status'])->toBe('ready');
    expect($result['category'])->toBe('harassment');
    expect($result['severity'])->toBe('high');
});

/* B4 Community broadcast composer: B6 binds the real composer over B4's stub. */

it('binds B6 real broadcast composer over B4 disabled stub', function () {
    expect(app(\App\Modules\Community\Contracts\BroadcastComposer::class))
        ->toBeInstanceOf(\App\Modules\AI\Community\BroadcastComposerService::class);
});

it('keeps the broadcast ai_disabled degradation identical with no key', function () {
    config()->set('ai.key', null);
    $estate = makeEstate();
    bindTenant($estate);

    $result = app(\App\Modules\Community\Contracts\BroadcastComposer::class)
        ->draft($estate->id, ['Water outage Sunday 9am to 12pm']);

    expect($result['status'])->toBe('ai_disabled');
    expect($result['message'])->toBe('AI drafting needs CasaPro Intelligence. Write your broadcast below and send it now.');
});

it('drafts a broadcast envelope against the fake transport when enabled', function () {
    aiEnable();
    aiFakeTransport()->queueText('{"formal":"Please note the water outage on Sunday.","warm":"Hey neighbours, quick heads up about Sunday water works."}');

    $estate = makeEstate();
    bindTenant($estate);

    $result = app(\App\Modules\Community\Contracts\BroadcastComposer::class)
        ->draft($estate->id, ['Water outage Sunday 9am to 12pm']);

    expect($result['status'])->toBe('ok');
    expect($result['body'])->toContain('water outage');
    expect($result['title'])->toBe('Water outage Sunday 9am to 12pm');
});

/* Consumed seams resolve the sibling modules' real adapters (bindIf precedence). */

it('resolves B4/Ops/Amenities real adapters over B6 consumed-seam stubs', function () {
    expect(app(\App\Modules\AI\Contracts\Announcements::class))
        ->not->toBeInstanceOf(\App\Modules\AI\Contracts\Stubs\AnnouncementsStub::class);
    expect(app(\App\Modules\AI\Contracts\TicketCreation::class))
        ->not->toBeInstanceOf(\App\Modules\AI\Contracts\Stubs\TicketCreationStub::class);
    expect(app(\App\Modules\AI\Contracts\AmenityService::class))
        ->not->toBeInstanceOf(\App\Modules\AI\Contracts\Stubs\AmenityServiceStub::class);
    expect(app(\App\Modules\AI\Contracts\ManagerData::class))
        ->not->toBeInstanceOf(\App\Modules\AI\Contracts\Stubs\ManagerDataStub::class);
});

/* B5 report writers bind over B6's stubs. */

it('resolves B5 real writers over the B6 report stubs', function () {
    expect(app(\App\Modules\AI\Contracts\InspectionReports::class))->not->toBeInstanceOf(InspectionReportsStub::class);
    expect(app(\App\Modules\AI\Contracts\OwnerReports::class))
        ->not->toBeInstanceOf(\App\Modules\AI\Contracts\Stubs\OwnerReportsStub::class);
    expect(app(\App\Modules\AI\Contracts\DocumentIntakeConsumer::class))
        ->not->toBeInstanceOf(\App\Modules\AI\Contracts\Stubs\DocumentIntakeConsumerStub::class);
});

/* Recurring jobs appear in the single schedule listing. */

it('pushes the AI recurring jobs into the schedule registrar', function () {
    $schedule = app(Schedule::class);
    (new ScheduleRegistrar)($schedule);

    $names = array_map(fn ($e) => $e->description, $schedule->events());

    expect($names)->toContain('ai-dunning-drafts')
        ->toContain('ai-anomaly-sentinel')
        ->toContain('ai-owner-reports');
});
