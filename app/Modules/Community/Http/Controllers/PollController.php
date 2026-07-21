<?php

namespace App\Modules\Community\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Community\Events\PollCertified;
use App\Modules\Community\Events\PollCreated;
use App\Modules\Community\Http\Requests\StorePollRequest;
use App\Modules\Community\Models\Poll;
use App\Modules\Community\Models\PollOption;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Polls / AGM voting (community.md). Members read polls and results; management
 * creates and certifies. Certification is step-up gated by the RequireStepUp
 * middleware on the route, then audited and frozen into a results snapshot.
 */
class PollController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Poll::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Poll::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Poll $p) => $this->summary($p),
        );
    }

    public function store(StorePollRequest $request, AutomationDispatcher $dispatcher): JsonResponse
    {
        if (! $this->allows($request, 'create', Poll::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $poll = Poll::create([
            'created_by' => $request->user()->id,
            'question' => $data['question'],
            'mode' => $data['mode'] ?? 'one_per_person',
            'anonymous' => (bool) ($data['anonymous'] ?? false),
            'status' => 'open',
            'closes_at' => $data['closes_at'] ?? null,
        ]);

        foreach ($data['options'] as $i => $option) {
            PollOption::create([
                'estate_id' => $poll->estate_id,
                'poll_id' => $poll->id,
                'label' => $option['label'],
                'position' => $i,
                'votes_count' => 0,
            ]);
        }

        $dispatcher->dispatch(new PollCreated((int) $poll->estate_id, ['poll_id' => $poll->id]));

        return $this->data($this->detail($poll->refresh(), withTallies: true), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $poll = Poll::find($id);

        if (! $poll) {
            return $this->error('not_found', 'Poll not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $poll)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($poll, withTallies: true));
    }

    public function results(Request $request, int $id): JsonResponse
    {
        $poll = Poll::find($id);

        if (! $poll) {
            return $this->error('not_found', 'Poll not found.', [], 404);
        }

        if (! $this->allows($request, 'results', $poll)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Certified polls serve the frozen snapshot; otherwise a live tally.
        $results = $poll->isCertified() && $poll->results_snapshot
            ? $poll->results_snapshot
            : $this->tallies($poll);

        return $this->data([
            'id' => $poll->id,
            'status' => $poll->status,
            'certified' => $poll->isCertified(),
            'certified_at' => $poll->certified_at?->toIso8601String(),
            'results' => $results,
        ]);
    }

    public function certify(Request $request, int $id, AutomationDispatcher $dispatcher, AuditWriter $audit): JsonResponse
    {
        $poll = Poll::find($id);

        if (! $poll) {
            return $this->error('not_found', 'Poll not found.', [], 404);
        }

        if (! $this->allows($request, 'certify', $poll)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if ($poll->isCertified()) {
            return $this->error('conflict', 'This poll is already certified.', [], 409);
        }

        $snapshot = $this->tallies($poll);

        $poll->forceFill([
            'status' => 'certified',
            'certified_by' => $request->user()->id,
            'certified_at' => now(),
            'results_snapshot' => $snapshot,
        ])->save();

        $audit->write(
            action: 'poll.certified',
            estateId: (int) $poll->estate_id,
            actorId: $request->user()->id,
            subjectType: Poll::class,
            subjectId: $poll->id,
            payload: ['snapshot' => $snapshot],
        );

        $dispatcher->dispatch(new PollCertified((int) $poll->estate_id, ['poll_id' => $poll->id]));

        return $this->data([
            'id' => $poll->id,
            'certified' => true,
            'certified_by' => (int) $poll->certified_by,
            'certified_at' => $poll->certified_at?->toIso8601String(),
        ]);
    }

    /** @return array<int,array{option_id:int,label:string,votes:int}> */
    private function tallies(Poll $poll): array
    {
        return $poll->options()->orderBy('position')->get()
            ->map(fn (PollOption $o) => [
                'option_id' => (int) $o->id,
                'label' => $o->label,
                'votes' => (int) $o->votes_count,
            ])->all();
    }

    private function summary(Poll $p): array
    {
        return [
            'id' => $p->id,
            'question' => $p->question,
            'mode' => $p->mode,
            'anonymous' => (bool) $p->anonymous,
            'status' => $p->status,
            'closes_at' => $p->closes_at?->toIso8601String(),
        ];
    }

    private function detail(Poll $p, bool $withTallies = false): array
    {
        $detail = $this->summary($p) + [
            'created_by' => $p->created_by,
            'certified_by' => $p->certified_by,
            'certified_at' => $p->certified_at?->toIso8601String(),
        ];

        if ($withTallies) {
            $detail['options'] = $this->tallies($p);
        }

        return $detail;
    }
}
