<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Payments\Http\Requests\CheckoutRequest;
use App\Modules\Payments\Policies\PaymentPolicy;
use App\Modules\Payments\Services\PaymentService;
use Illuminate\Http\JsonResponse;

/**
 * Card/transfer checkout init (billing.md). IDEMPOTENT (EnsureIdempotency
 * middleware). The amount is recomputed server-side from the invoice balance; a
 * client-sent amount is ignored (checklist item 1).
 */
class CheckoutController extends ApiController
{
    use HandlesModuleAuth;

    public function store(CheckoutRequest $request, PaymentService $payments): JsonResponse
    {
        $data = $request->validated();

        $invoice = Invoice::find($data['invoice_id']);

        if (! $invoice) {
            return $this->error('not_found', 'Invoice not found.', [], 404);
        }

        if (! $this->policyAllows($request, PaymentPolicy::class, 'checkout', $invoice)) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        if ((int) $invoice->balance <= 0) {
            return $this->error('conflict', 'Invoice has no outstanding balance.', [], 409);
        }

        $payment = $payments->checkout($invoice, $data['channel'], $data['callback_url'] ?? null, $request->user());

        return $this->data([
            'payment_id' => $payment->id,
            'reference' => $payment->reference,
            'amount' => (int) $payment->amount,
            'channel' => $payment->channel,
            'authorization_url' => $payment->getAttribute('authorization_url'),
            'dva' => $payment->getAttribute('dva'),
            'status' => $payment->status,
        ], ['idempotent_replay' => false], 201);
    }
}
