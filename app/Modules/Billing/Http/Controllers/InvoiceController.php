<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\ArrearsService;
use App\Modules\Billing\Services\ExportService;
use App\Modules\Billing\Support\Access;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends ApiController
{
    use HandlesModuleAuth;

    public function index(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Invoice::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $query = Invoice::query()->orderByDesc('id');

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->integer('unit_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('cycle_id')) {
            $query->where('cycle_id', $request->integer('cycle_id'));
        }
        if ($request->boolean('overdue')) {
            $query->where('balance', '>', 0)->whereNotNull('due_at')->where('due_at', '<', now());
        }

        return $this->paginated(
            $query->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Invoice $i) => $this->summary($i),
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $invoice = Invoice::with('items')->find($id);

        if (! $invoice) {
            return $this->error('not_found', 'Invoice not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $invoice)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        return $this->data($this->detail($invoice));
    }

    /** GET /me/invoices: resident scope, own units only (IDOR-safe). */
    public function own(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewOwn', Invoice::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $unitIds = $this->callerUnitIds($request);

        return $this->paginated(
            Invoice::query()->whereIn('unit_id', $unitIds)->orderByDesc('id')
                ->cursorPaginate(min(100, (int) $request->integer('per_page', 25))),
            fn (Invoice $i) => $this->summary($i),
        );
    }

    public function receipt(Request $request, int $id, ExportService $exports): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (! $invoice) {
            return $this->error('not_found', 'Invoice not found.', [], 404);
        }

        if (! $this->allows($request, 'view', $invoice)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $format = $request->query('format') === 'pdf' ? 'pdf' : 'csv';

        return $this->data([
            'invoice_id' => $invoice->id,
            'format' => $format,
            'url' => $exports->signedUrl('receipt', $invoice->estate_id, ['invoice' => $invoice->id, 'format' => $format]),
        ]);
    }

    public function arrears(Request $request, int $unitId, ArrearsService $arrears, ExportService $exports): JsonResponse
    {
        // Management estate-wide; a resident only their own unit.
        if (! Access::manages($request->user()) && ! Access::occupiesUnit($request->user(), $unitId)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $statement = $arrears->statement($unitId);

        if ($request->query('format') === 'pdf') {
            $statement['url'] = $exports->signedUrl('arrears', Access::estateId(), ['unit' => $unitId, 'format' => 'pdf']);
        }

        return $this->data($statement);
    }

    public function export(Request $request, ExportService $exports, AuditWriter $audit): JsonResponse
    {
        if (! $this->allows($request, 'export', Invoice::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if (! $this->steppedUp($request)) {
            return $this->error('forbidden', 'Step-up authentication required.', ['step_up' => 'required'], 403);
        }

        $format = $request->query('format') === 'pdf' ? 'pdf' : 'csv';
        $estateId = Access::estateId();

        $audit->write('billing.export_invoices', $estateId, $request->user()->id, subjectType: 'billing.export', payload: ['format' => $format]);

        return $this->data([
            'format' => $format,
            'url' => $exports->signedUrl('invoices', $estateId, ['format' => $format]),
        ]);
    }

    /** @return array<int> */
    private function callerUnitIds(Request $request): array
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', Access::estateId())
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->pluck('unit_id')->all() ?: [0];
    }

    private function summary(Invoice $i): array
    {
        return [
            'id' => $i->id,
            'unit_id' => $i->unit_id,
            'cycle_id' => $i->cycle_id,
            'status' => $i->status,
            'amount' => (int) $i->amount,
            'balance' => (int) $i->balance,
            'due_at' => $i->due_at?->toIso8601String(),
        ];
    }

    private function detail(Invoice $i): array
    {
        return $this->summary($i) + [
            'penalty_accrued' => (int) $i->penalty_accrued,
            'items' => $i->items->map(fn ($it) => [
                'id' => $it->id,
                'label' => $it->label,
                'basis' => $it->basis,
                'quantity' => (int) $it->quantity,
                'unit_price' => (int) $it->unit_price,
                'amount' => (int) $it->amount,
            ])->all(),
        ];
    }
}
