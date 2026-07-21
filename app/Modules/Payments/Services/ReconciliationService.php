<?php

namespace App\Modules\Payments\Services;

use App\Modules\Billing\Events\PaymentReceived;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\WalletService;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\VirtualAccount;
use App\Support\Drivers\PaymentDriver;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Reconciles a verified transaction to an invoice, posts the wallet credit, marks
 * the payment settled, and fires PaymentReceived (receipt, arrears recalc,
 * service-block lift, thank-you) via the AutomationDispatcher (billing.md 4).
 *
 * Reconciliation is exceptions-first (SYNTHESIS 2.4): a transaction that matches a
 * payment auto-settles; one that cannot be matched to an invoice lands as an
 * `unmatched` payment for the one-tap Match/Reject console queue.
 *
 * Idempotent: a payment already `success` is never credited twice, so a webhook
 * replay is safe even past the dedupe layer.
 */
class ReconciliationService
{
    public function __construct(
        private PaymentDriver $driver,
        private WalletService $wallets,
        private AutomationDispatcher $dispatcher,
        private AuditWriter $audit,
        private TenantContext $tenant,
    ) {}

    /**
     * @param  array{reference?:string, account_number?:string, amount?:int}  $event
     */
    public function reconcile(array $event): string
    {
        $reference = $event['reference'] ?? '';

        $payment = Payment::withoutEstateScope()
            ->where('provider_reference', $reference)
            ->orWhere('reference', $reference)
            ->first();

        if ($payment) {
            // Trust the authoritative provider status, not the webhook body alone.
            $verified = $this->driver->verifyTransaction($payment->provider_reference ?: $reference);

            if (($verified['status'] ?? 'failed') !== 'success') {
                $payment->forceFill(['status' => 'failed'])->save();

                return 'failed';
            }

            $amount = (int) ($verified['amount'] ?: $payment->amount);
            $this->applyPayment($payment, $amount);

            return 'matched';
        }

        return $this->recordUnmatched($event);
    }

    public function applyPayment(Payment $payment, int $amountKobo): void
    {
        if ($payment->status === 'success') {
            return; // Already reconciled: never credit twice.
        }

        $estate = Estate::find($payment->estate_id);
        if ($estate) {
            $this->tenant->set($estate);
        }

        DB::transaction(function () use ($payment, $amountKobo) {
            if ($payment->unit_id) {
                $wallet = $this->wallets->forUnit($payment->estate_id, $payment->unit_id);
                $this->wallets->credit($wallet, $amountKobo, 'payment:'.$payment->id);
            }

            $invoice = $payment->invoice_id
                ? Invoice::withoutEstateScope()->find($payment->invoice_id)
                : null;

            if ($invoice) {
                $newBalance = max(0, (int) $invoice->balance - $amountKobo);
                $invoice->forceFill([
                    'balance' => $newBalance,
                    'status' => $newBalance === 0 ? 'paid' : 'partial',
                    'paid_at' => $newBalance === 0 ? now() : $invoice->paid_at,
                ])->save();
            }

            $payment->forceFill([
                'status' => 'success',
                'paid_at' => now(),
            ])->save();
        });

        $this->audit->write(
            action: 'payment.received',
            estateId: $payment->estate_id,
            actorId: $payment->user_id,
            actorKind: 'system',
            subjectType: Payment::class,
            subjectId: $payment->id,
            payload: ['amount' => $amountKobo, 'invoice_id' => $payment->invoice_id],
        );

        $this->dispatcher->dispatch(new PaymentReceived($payment->estate_id, [
            'payment_id' => $payment->id,
            'invoice_id' => $payment->invoice_id,
            'amount' => $amountKobo,
        ]));
    }

    /**
     * A credit we cannot map to an existing payment. If it lands on a known unit
     * DVA we can attribute the estate/unit; otherwise it stays in webhook_events
     * only. Either way it never auto-credits an invoice.
     */
    private function recordUnmatched(array $event): string
    {
        $account = $event['account_number'] ?? null;
        $va = null;

        if ($account) {
            foreach (VirtualAccount::withoutEstateScope()->get() as $candidate) {
                if ($candidate->account_number === $account) {
                    $va = $candidate;
                    break;
                }
            }
        }

        if (! $va) {
            return 'unresolved';
        }

        Payment::withoutEstateScope()->create([
            'estate_id' => $va->estate_id,
            'unit_id' => $va->unit_id,
            'invoice_id' => null,
            'reference' => 'unmatched_'.($event['reference'] ?? uniqid()),
            'provider' => config('casapro.features.payments.driver', 'fake'),
            'provider_reference' => $event['reference'] ?? null,
            'channel' => 'transfer',
            'amount' => (int) ($event['amount'] ?? 0),
            'status' => 'unmatched',
            'purpose' => 'invoice',
            'paid_at' => now(),
        ]);

        return 'unmatched';
    }

    /**
     * Console Match action: attach an unmatched payment to an invoice and settle.
     */
    public function match(Payment $payment, Invoice $invoice): void
    {
        $payment->forceFill([
            'invoice_id' => $invoice->id,
            'unit_id' => $invoice->unit_id,
            'status' => 'pending',
        ])->save();

        $this->applyPayment($payment, (int) $payment->amount);
    }
}
