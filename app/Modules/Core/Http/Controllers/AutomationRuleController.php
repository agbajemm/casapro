<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Models\AutomationRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Estate automation rules screen (PLAYBOOK 7A). Stock rules toggleable; simple
 * builder (trigger + conditions + actions) and advanced JSON mode both post here.
 * Tenant-scoped via BelongsToEstate + ResolveEstate.
 */
class AutomationRuleController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AutomationRule::class);

        $rules = AutomationRule::orderByDesc('is_stock')->orderBy('name')->get()
            ->map(fn (AutomationRule $r) => $this->row($r))->values();

        return $this->data($rules);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', AutomationRule::class);

        $validated = $this->validated($request);
        $rule = AutomationRule::create($validated);

        return $this->data($this->row($rule), status: 201);
    }

    public function show(Request $request, AutomationRule $rule): JsonResponse
    {
        $this->authorize('view', $rule);

        $recentRuns = AutomationRun::where('automation_rule_id', $rule->id)
            ->orderByDesc('id')->limit(10)->get()
            ->map(fn ($run) => [
                'id' => $run->id,
                'outcome' => $run->outcome,
                'created_at' => $run->created_at->toIso8601String(),
            ])->values();

        return $this->data($this->row($rule) + ['recent_runs' => $recentRuns]);
    }

    public function update(Request $request, AutomationRule $rule): JsonResponse
    {
        $this->authorize('update', $rule);

        $rule->fill($this->validated($request, partial: true))->save();

        return $this->data($this->row($rule));
    }

    public function destroy(Request $request, AutomationRule $rule): JsonResponse
    {
        $this->authorize('delete', $rule);

        abort_if($rule->is_stock, 409, 'Stock rules cannot be deleted; pause them instead.');
        $rule->delete();

        return $this->data(['deleted' => true]);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$req, 'string', 'max:120'],
            'trigger' => [$req, 'string', 'max:120'],
            'conditions' => ['nullable', 'array'],
            'actions' => ['nullable', 'array'],
            'status' => ['sometimes', 'in:active,paused'],
            'throttle_window' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function row(AutomationRule $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'trigger' => $r->trigger,
            'conditions' => $r->conditions,
            'actions' => $r->actions,
            'status' => $r->status,
            'is_stock' => $r->is_stock,
            'throttle_window' => $r->throttle_window,
            'last_fired_at' => $r->last_fired_at?->toIso8601String(),
        ];
    }
}
