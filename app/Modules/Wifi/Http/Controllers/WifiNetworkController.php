<?php

namespace App\Modules\Wifi\Http\Controllers;

use App\Modules\Access\Support\Access;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Wifi\Events\WifiNetworkCreated;
use App\Modules\Wifi\Http\Requests\StoreWifiNetworkRequest;
use App\Modules\Wifi\Http\Requests\UpdateWifiNetworkRequest;
use App\Modules\Wifi\Models\WifiNetwork;
use App\Modules\Wifi\Services\WifiService;
use App\Modules\Wifi\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** WiFi networks CRUD (wifi.md 2.1). Instructions sanitized on write. */
class WifiNetworkController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', WifiNetwork::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $user = $request->user();
        $query = WifiNetwork::query()->orderByDesc('id');

        // Residents only see networks in a scope they occupy (unit-scope hidden
        // from other units, checklist 10).
        if (! Access::managesFacility($user)) {
            $unitIds = Access::occupiedUnitIds($user);
            $query->where(function ($q) use ($unitIds) {
                $q->whereIn('scope', ['estate', 'amenity', 'building'])
                    ->orWhere(fn ($q2) => $q2->where('scope', 'unit')->whereIn('scope_id', $unitIds ?: [0]));
            });
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (WifiNetwork $n) => WifiService::presentNetwork($n),
        );
    }

    public function store(StoreWifiNetworkRequest $request, AutomationDispatcher $automation): JsonResponse
    {
        if (! $this->allows($request, 'create', WifiNetwork::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $network = WifiNetwork::create([
            'estate_id' => Access::estateId(),
            'scope' => $data['scope'],
            'scope_id' => $data['scope_id'] ?? null,
            'ssid' => $data['ssid'],
            'security_type' => $data['security_type'],
            'band' => $data['band'] ?? null,
            'instructions_html' => HtmlSanitizer::clean($data['instructions'] ?? null),
            'isp_contact' => $data['isp_contact'] ?? null,
            'sharing_rule' => $data['sharing_rule'] ?? 'none',
            'created_by' => $request->user()->id,
        ]);

        $automation->dispatch(new WifiNetworkCreated($network->estate_id, ['network_id' => $network->id]));

        return $this->data(WifiService::presentNetwork($network), status: 201);
    }

    public function show(Request $request, int $network): JsonResponse
    {
        $model = WifiNetwork::find($network);
        if (! $model) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! $this->allows($request, 'view', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data(WifiService::presentNetwork($model));
    }

    public function update(UpdateWifiNetworkRequest $request, int $network): JsonResponse
    {
        $model = WifiNetwork::find($network);
        if (! $model) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! $this->allows($request, 'update', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();
        foreach (['ssid', 'security_type', 'band', 'sharing_rule'] as $field) {
            if (array_key_exists($field, $data)) {
                $model->{$field} = $data[$field];
            }
        }
        if (array_key_exists('instructions', $data)) {
            $model->instructions_html = HtmlSanitizer::clean($data['instructions']);
        }
        if (array_key_exists('isp_contact', $data)) {
            $model->isp_contact = $data['isp_contact'];
        }
        $model->save();

        return $this->data(WifiService::presentNetwork($model));
    }

    public function destroy(Request $request, int $network): JsonResponse
    {
        $model = WifiNetwork::find($network);
        if (! $model) {
            return $this->error('not_found', 'Network not found.', [], 404);
        }
        if (! $this->allows($request, 'delete', $model)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $model->delete();

        return $this->data(['id' => $network, 'deleted' => true]);
    }
}
