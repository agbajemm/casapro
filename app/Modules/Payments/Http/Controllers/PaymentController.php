<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Payments\Http\Requests\MatchPaymentRequest;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\ReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Exceptions-first reconciliation (SYNTHESIS 2.4, binding). Auto-matched payments
 * collapse to a count; the unmatched queue is the one-tap Match/Reject surface.
 *
 * These console endpoints realize the queue the build order requires; they are
 * filed for a billing.md CHANGELOG addition in docs/qa/REQUESTS.md.
 */
class PaymentController extends ApiController
{
    use HandlesModuleAuth;

    public function reconciliation(Request $request): JsonResponse
    {
        if (! $this->allows($request, 'viewAny', Payment::class)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        // The billing reconciliation surface is about invoice-destined money only.
        // Amenity-booking payments (purpose=amenity_booking, unit_id/invoice_id
        // NULL, B4 seam) settle against a reservation, never a wallet or invoice,
        // so they are excluded here and can never land in the Match/Reject queue.
        $autoMatched = Payment::query()->where('purpose', 'invoice')->where('status', 'success')->count();

        $unmatched = Payment::query()->where('purpose', 'invoice')->where('status', 'unmatched')->orderByDesc('id')->limit(100)->get()
            ->map(fn (Payment $p) => [
                'payment_id' => $p->id,
                'unit_id' => $p->unit_id,
                'amount' => (int) $p->amount,
                'reference' => $p->provider_reference ?? $p->reference,
                'received_at' => $p->paid_at?->toIso8601String(),
            ])->all();

        return $this->data([
            'auto_matched_count' => $autoMatched,
            'unmatched' => $unmatched,
            'unmatched_count' => count($unmatched),
        ]);
    }

    public function match(MatchPaymentRequest $request, int $id, ReconciliationService $service): JsonResponse
    {
        $payment = Payment::where('status', 'unmatched')->find($id);

        if (! $payment) {
            return $this->error('not_found', 'Unmatched payment not found.', [], 404);
        }

        if (! $this->allows($request, 'match', $payment)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $invoice = Invoice::find($request->validated()['invoice_id']);

        if (! $invoice) {
            return $this->error('validation_failed', 'Unknown invoice.', ['invoice_id' => 'not_found'], 422);
        }

        $service->match($payment, $invoice);

        return $this->data(['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'status' => 'matched']);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $payment = Payment::where('status', 'unmatched')->find($id);

        if (! $payment) {
            return $this->error('not_found', 'Unmatched payment not found.', [], 404);
        }

        if (! $this->allows($request, 'reject', $payment)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $payment->forceFill(['status' => 'failed', 'meta' => array_merge($payment->meta ?? [], ['rejected' => true])])->save();

        return $this->data(['payment_id' => $payment->id, 'status' => 'rejected']);
    }
}
