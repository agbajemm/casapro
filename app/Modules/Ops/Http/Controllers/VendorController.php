<?php

namespace App\Modules\Ops\Http\Controllers;

use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Ops\Http\Requests\StoreVendorDocumentRequest;
use App\Modules\Ops\Http\Requests\StoreVendorRequest;
use App\Modules\Ops\Http\Requests\UpdateVendorRequest;
use App\Modules\Ops\Models\Vendor;
use App\Modules\Ops\Models\VendorDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vendor registry with document expiry alerts (ops.md). Role-gated: a resident
 * listing vendors gets 403 (checklist item 5). Expiry is flagged at 30/7/1 days.
 */
class VendorController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Vendor::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Vendor::query()
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('doc_status'), fn ($q) => $q->where('doc_status', $request->string('doc_status')))
            ->orderBy('name');

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Vendor $v) => $this->summary($v),
        );
    }

    public function store(StoreVendorRequest $request): JsonResponse
    {
        if (! $this->allows($request, 'create', Vendor::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $vendor = Vendor::create($request->validated());

        return $this->data($this->summary($vendor), status: 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $vendor = Vendor::find($id);

        if (! $vendor) {
            return $this->error('not_found', 'Vendor not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $vendor)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->summary($vendor) + [
            'contact_name' => $vendor->contact_name,
            'phone' => $vendor->phone,
            'email' => $vendor->email,
            'documents' => $vendor->documents()->orderByDesc('id')->get()
                ->map(fn (VendorDocument $d) => $this->presentDocument($d))->all(),
        ]);
    }

    public function update(UpdateVendorRequest $request, int $id): JsonResponse
    {
        $vendor = Vendor::find($id);

        if (! $vendor) {
            return $this->error('not_found', 'Vendor not found.', [], 404);
        }

        if (! $this->allows($request, 'update', $vendor)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $vendor->fill($request->validated())->save();

        return $this->data($this->summary($vendor));
    }

    public function documents(Request $request, int $id): JsonResponse
    {
        $vendor = Vendor::find($id);

        if (! $vendor) {
            return $this->error('not_found', 'Vendor not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $vendor)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data(
            $vendor->documents()->orderByDesc('id')->get()
                ->map(fn (VendorDocument $d) => $this->presentDocument($d))->all(),
        );
    }

    public function storeDocument(StoreVendorDocumentRequest $request, int $id): JsonResponse
    {
        $vendor = Vendor::find($id);

        if (! $vendor) {
            return $this->error('not_found', 'Vendor not found.', [], 404);
        }

        if (! $this->allows($request, 'addDocument', $vendor)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $data = $request->validated();

        $document = VendorDocument::create([
            'estate_id' => $vendor->estate_id,
            'vendor_id' => $vendor->id,
            'kind' => $data['kind'] ?? null,
            'upload_token' => $data['upload_token'],
            'expires_at' => $data['expires_at'],
            'status' => 'valid',
        ]);

        // Roll the vendor's aggregate doc_status up from its most urgent document.
        $this->refreshDocStatus($vendor);

        return $this->data($this->presentDocument($document), status: 201);
    }

    private function summary(Vendor $v): array
    {
        return [
            'id' => $v->id,
            'name' => $v->name,
            'category' => $v->category,
            'doc_status' => $v->doc_status,
            'status' => $v->status,
        ];
    }

    private function presentDocument(VendorDocument $d): array
    {
        [$status, $days, $alertLevel] = $this->expiry($d);

        return [
            'id' => $d->id,
            'vendor_id' => $d->vendor_id,
            'kind' => $d->kind,
            'expires_at' => $d->expires_at?->toDateString(),
            'days_to_expiry' => $days,
            'status' => $status,
            // Alert level per ops.md: fires at 30, 7 and 1 days, else null.
            'alert_level' => $alertLevel,
        ];
    }

    /**
     * @return array{0:string,1:?int,2:?int} [status, days_to_expiry, alert_level]
     */
    private function expiry(VendorDocument $d): array
    {
        if (! $d->expires_at) {
            return ['valid', null, null];
        }

        $days = (int) ceil(now()->startOfDay()->diffInDays($d->expires_at->copy()->startOfDay(), false));

        if ($days < 0) {
            return ['expired', $days, null];
        }

        $status = $days <= 30 ? 'expiring' : 'valid';

        $alertLevel = null;
        foreach ([1, 7, 30] as $threshold) {
            if ($days <= $threshold) {
                $alertLevel = $threshold;
                break;
            }
        }

        return [$status, $days, $alertLevel];
    }

    private function refreshDocStatus(Vendor $vendor): void
    {
        $status = 'none';

        foreach ($vendor->documents()->get() as $doc) {
            [$docStatus] = $this->expiry($doc);
            if ($docStatus === 'expired') {
                $status = 'expired';
                break;
            }
            if ($docStatus === 'expiring') {
                $status = 'expiring';
            } elseif ($status === 'none') {
                $status = 'valid';
            }
        }

        $vendor->forceFill(['doc_status' => $status])->save();
    }
}
