<?php

namespace App\Modules\AI\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AI\Http\DegradedResponse;
use App\Modules\AI\Http\Requests\CreateConversationRequest;
use App\Modules\AI\Http\Resources\ConversationResource;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Services\AiGate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ai.md conversation endpoints: create, list, read. Creation is a no-op returning
 * the disabled shape when AI is off, so the client renders the connect card.
 */
class AiConversationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private AiGate $gate, private TenantContext $tenant) {}

    public function store(CreateConversationRequest $request): JsonResponse
    {
        $this->authorize('create', [AiConversation::class, $request->surface()]);

        if (! $this->gate->enabled()) {
            return DegradedResponse::disabled();
        }

        $conversation = AiConversation::create([
            'estate_id' => $this->tenant->id(),
            'user_id' => $request->user()->id,
            'surface' => $request->surface(),
            'status' => 'active',
        ]);

        return response()->json([
            'data' => [
                'id' => $conversation->id,
                'surface' => $conversation->surface,
                'status' => $conversation->status,
                'created_at' => $conversation->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AiConversation::class);

        $conversations = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->when($request->query('surface'), fn ($q, $s) => $q->where('surface', $s))
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (AiConversation $c) => [
                'id' => $c->id,
                'surface' => $c->surface,
                'status' => $c->status,
                'created_at' => $c->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $conversations]);
    }

    public function show(AiConversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $conversation->load('messages');

        return response()->json(['data' => (new ConversationResource($conversation))->resolve()]);
    }
}
