<?php

use App\Modules\AI\Features\BroadcastComposer;
use App\Modules\AI\Features\CollectionsAgent;
use App\Modules\AI\Features\TicketTriage;
use App\Modules\AI\Vision\DocumentIntake;
use App\Modules\AI\Vision\ExpenseSnap;
use App\Modules\AI\Vision\IdIntake;
use App\Modules\AI\Vision\IncidentSnap;
use App\Modules\AI\Vision\MeterSnap;
use App\Modules\AI\Vision\PlateGlance;

/*
 * Every surface degrades to a designed disabled state with no key (HTTP-200 shape
 * at the API, `available:false` at the service). With a key, features run against
 * the fake transport (never the live API).
 */

it('triage, broadcast, collections and meter-snap all degrade when AI is off', function () {
    config()->set('ai.key', null);
    $estate = makeEstate();
    bindTenant($estate);

    expect(app(TicketTriage::class)->classify($estate->id, 'Leak', 'Sink leaking')['available'])->toBeFalse();
    expect(app(BroadcastComposer::class)->draft($estate->id, ['Water outage Sunday'])['available'])->toBeFalse();
    expect(app(CollectionsAgent::class)->runNightly($estate->id))->toBe(0);
    expect(app(MeterSnap::class)->read($estate->id, 'not-an-image')['status'])->toBe('disabled');
});

it('has all seven vision automations degrade to a disabled state with no key', function () {
    config()->set('ai.key', null);
    $estate = makeEstate();
    bindTenant($estate);

    expect(app(MeterSnap::class)->read($estate->id, 'x')['status'])->toBe('disabled');
    expect(app(PlateGlance::class)->read($estate->id, 'x')['status'])->toBe('disabled');
    expect(app(IdIntake::class)->extract($estate->id, 'x')['status'])->toBe('disabled');
    expect(app(ExpenseSnap::class)->extract($estate->id, 'x')['status'])->toBe('disabled');
    expect(app(DocumentIntake::class)->extract($estate->id, 'x')['status'])->toBe('disabled');
    expect(app(IncidentSnap::class)->classify($estate->id, 'x')['status'])->toBe('disabled');
    expect(app(\App\Modules\AI\Vision\InspectionComparator::class)->compareRoom($estate->id, 'a', 'b', 'Kitchen')['status'])->toBe('disabled');
});

it('dispatches the batch/digest jobs without error when AI is off', function () {
    config()->set('ai.key', null);
    $estate = makeEstate();
    bindTenant($estate);

    app(\App\Modules\AI\Jobs\GenerateDunningDrafts::class, ['estateId' => $estate->id])->handle(app(CollectionsAgent::class));
    app(\App\Modules\AI\Jobs\RunAnomalySentinel::class, ['estateId' => $estate->id])->handle(app(\App\Modules\AI\Features\AnomalySentinel::class));

    expect(true)->toBeTrue();
});

it('classifies a ticket against the fake transport when enabled', function () {
    aiEnable();
    aiFakeTransport()->queueText(file_get_contents(base_path('tests/Fixtures/ai/triage_output.json')));

    $estate = makeEstate();
    bindTenant($estate);

    $result = app(TicketTriage::class)->classify($estate->id, 'Kitchen sink', 'The sink is leaking badly.');

    expect($result['available'])->toBeTrue();
    expect($result['category'])->toBe('plumbing');
    expect($result['emergency'])->toBeFalse();
});

it('writes dunning drafts through the seam for each arrears account', function () {
    aiEnable();
    aiFakeTransport()->queueText(file_get_contents(base_path('tests/Fixtures/ai/dunning_output.json')));

    $estate = makeEstate();
    bindTenant($estate);

    // Arrears seam returns one overdue account.
    app()->bind(\App\Modules\AI\Contracts\ArrearsProvider::class, fn () => new class implements \App\Modules\AI\Contracts\ArrearsProvider
    {
        public function openArrears(int $estateId): array
        {
            return [[
                'user_id' => 1, 'occupancy_id' => 5, 'amount_kobo' => 12000000, 'days_overdue' => 10,
                'invoice_ref' => '42', 'payment_link' => '/pay/42', 'history_summary' => 'first reminder',
            ]];
        }
    });

    // A recording fake for the dunning seam (avoids touching B2's table in the test).
    $spy = new class implements \App\Modules\AI\Contracts\DunningDrafts
    {
        public array $drafts = [];

        public function writeDraft(int $estateId, array $draft): int
        {
            $this->drafts[] = $draft;

            return count($this->drafts);
        }
    };
    app()->instance(\App\Modules\AI\Contracts\DunningDrafts::class, $spy);

    $written = app(CollectionsAgent::class)->runNightly($estate->id);

    expect($written)->toBe(1);
    expect($spy->drafts)->toHaveCount(1);
    expect($spy->drafts[0]['tone_level'])->toBe(2); // 10 days overdue -> level 2

});
