<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\NotificationWriter;
use App\Modules\Ops\Events\TicketAssigned;
use App\Modules\Ops\Events\TicketClosed;
use App\Modules\Ops\Http\Requests\AssignTicketRequest;
use App\Modules\Ops\Http\Requests\RateTicketRequest;
use App\Modules\Ops\Http\Requests\StoreCommentRequest;
use App\Modules\Ops\Http\Requests\StoreTicketRequest;
use App\Modules\Ops\Http\Requests\TransitionTicketRequest;
use App\Modules\Ops\Models\Ticket;
use App\Modules\Ops\Models\TicketAssignment;
use App\Modules\Ops\Models\TicketComment;
use App\Modules\Ops\Notifications\TicketAssignedNotification;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Ops\Services\TicketService;
use App\Modules\Ops\Support\TicketStateMachine;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Maintenance tickets (ops.md Section 2). Operations roles run the queue; residents
 * open tickets and read only their own (object-level ownership, checklist item 1).
 */
class TicketController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Ticket::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Ticket::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('assignee'), fn ($q) => $q->where('assigned_staff_id', $request->integer('assignee')))
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Ticket $t) => $this->summary($t),
        );
    }

    public function store(StoreTicketRequest $request, TicketService $tickets): JsonResponse
    {
        if (! $this->allows($request, 'create', Ticket::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $estateId = app(TenantContext::class)->id();
        $ticket = $tickets->create($request->user(), $estateId, $request->validated());

        return $this->data($this->detail($ticket) + [
            'triage' => ['ai_enabled' => false, 'status' => 'manual'],
        ], status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $ticket = Ticket::find($id);

        if (! $ticket) {
            return $this->error('not_found', 'Ticket not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $ticket)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($ticket, withRelations: true));
    }

    public function own(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewOwn', Ticket::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Ticket::query()
            ->where('reported_by', $request->user()->id)
            ->orderByDesc('id');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Ticket $t) => $this->summary($t),
        );
    }

    public function comment(Request $request, int $id, StoreCommentRequest $commentRequest): JsonResponse
    {
        $ticket = Ticket::find($id);

        if (! $ticket) {
            return $this->error('not_found', 'Ticket not found.', [], 404);
        }

        if (! $this->allows($request, 'comment', $ticket)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $commentRequest->validated();

        $comment = TicketComment::create([
            'estate_id' => $ticket->estate_id,
            'ticket_id' => $ticket->id,
            'author_id' => $request->user()->id,
            'body' => $data['body'],
            'photos' => $data['photos'] ?? null,
        ]);

        return $this->data($this->presentComment($comment), status: 201);
    }

    public function assign(Request $request, int $id, AssignTicketRequest $assignRequest, AutomationDispatcher $dispatcher, NotificationWriter $writer): JsonResponse
    {
        $ticket = Ticket::find($id);

        if (! $ticket) {
            return $this->error('not_found', 'Ticket not found.', [], 404);
        }

        if (! $this->allows($request, 'assign', $ticket)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $assignRequest->validated();

        TicketAssignment::create([
            'estate_id' => $ticket->estate_id,
            'ticket_id' => $ticket->id,
            'staff_id' => $data['staff_id'] ?? null,
            'vendor_id' => $data['vendor_id'] ?? null,
            'assigned_by' => $request->user()->id,
            'note' => $data['note'] ?? null,
        ]);

        $ticket->forceFill([
            'assigned_staff_id' => $data['staff_id'] ?? null,
            'assigned_vendor_id' => $data['vendor_id'] ?? null,
            'status' => $ticket->status === 'open' ? 'in_progress' : $ticket->status,
        ])->save();

        $dispatcher->dispatch(new TicketAssigned($ticket->estate_id, [
            'ticket_id' => $ticket->id,
            'staff_id' => $data['staff_id'] ?? null,
            'vendor_id' => $data['vendor_id'] ?? null,
        ]));

        if ($ticket->reported_by) {
            (new TicketAssignedNotification($ticket->estate_id, $ticket->id, (string) $ticket->reference))
                ->deliver($writer, (int) $ticket->reported_by);
        }

        return $this->data($this->detail($ticket->refresh()));
    }

    public function status(Request $request, int $id, TransitionTicketRequest $transitionRequest, AutomationDispatcher $dispatcher): JsonResponse
    {
        $ticket = Ticket::find($id);

        if (! $ticket) {
            return $this->error('not_found', 'Ticket not found.', [], 404);
        }

        if (! $this->allows($request, 'transition', $ticket)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $to = $transitionRequest->validated()['to'];

        if (! TicketStateMachine::allows($ticket->status, $to)) {
            return $this->error('conflict', "Illegal transition from {$ticket->status} to {$to}.", [], 409);
        }

        $ticket->status = $to;

        if ($to === 'closed') {
            $ticket->closed_at = now();
        }

        $ticket->save();

        if ($to === 'closed') {
            $dispatcher->dispatch(new TicketClosed($ticket->estate_id, ['ticket_id' => $ticket->id]));
        }

        return $this->data($this->detail($ticket));
    }

    public function rating(Request $request, int $id, RateTicketRequest $rateRequest): JsonResponse
    {
        $ticket = Ticket::find($id);

        if (! $ticket) {
            return $this->error('not_found', 'Ticket not found.', [], 404);
        }

        // Only the reporting resident may rate (object-level ownership).
        if (! $this->allows($request, 'rate', $ticket)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // Rating is accepted only in the closed state (checklist item 3).
        if ($ticket->status !== 'closed') {
            return $this->error('conflict', 'A ticket can be rated only after it is closed.', [], 409);
        }

        $data = $rateRequest->validated();

        $ticket->forceFill([
            'rating_stars' => $data['stars'],
            'rating_note' => $data['note'] ?? null,
            'rated_at' => now(),
        ])->save();

        return $this->data($this->detail($ticket));
    }

    private function summary(Ticket $t): array
    {
        return [
            'id' => $t->id,
            'reference' => $t->reference,
            'unit_id' => $t->unit_id,
            'category' => $t->category,
            'priority' => $t->priority,
            'title' => $t->title,
            'status' => $t->status,
            'sla' => $this->sla($t),
            'rating_stars' => $t->rating_stars,
            'created_at' => $t->created_at?->toIso8601String(),
        ];
    }

    private function detail(Ticket $t, bool $withRelations = false): array
    {
        $detail = $this->summary($t) + [
            'description' => $t->description,
            'assigned_staff_id' => $t->assigned_staff_id,
            'assigned_vendor_id' => $t->assigned_vendor_id,
            'rating_note' => $t->rating_note,
            'closed_at' => $t->closed_at?->toIso8601String(),
            'sos_alert_id' => $t->sos_alert_id,
            'photos' => $t->photos ?? [],
        ];

        if ($withRelations) {
            $detail['comments'] = $t->comments()->orderBy('id')->get()->map(fn (TicketComment $c) => $this->presentComment($c))->all();
            $detail['assignments'] = $t->assignments()->orderBy('id')->get()->map(fn (TicketAssignment $a) => [
                'id' => $a->id,
                'staff_id' => $a->staff_id,
                'vendor_id' => $a->vendor_id,
                'note' => $a->note,
                'assigned_at' => $a->created_at?->toIso8601String(),
            ])->all();
        }

        return $detail;
    }

    private function sla(Ticket $t): array
    {
        return [
            'respond_by' => $t->respond_by?->toIso8601String(),
            'resolve_by' => $t->resolve_by?->toIso8601String(),
            'breached' => (bool) $t->breached,
        ];
    }

    private function presentComment(TicketComment $c): array
    {
        return [
            'id' => $c->id,
            'author_id' => $c->author_id,
            'body' => $c->body,
            'photos' => $c->photos ?? [],
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }
}
