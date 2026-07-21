<?php

namespace App\Modules\Payments\Services;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\VirtualAccount;
use App\Support\Drivers\PaymentDriver;
use Illuminate\Support\Str;

/**
 * Initializes card/transfer checkout through the PaymentDriver (billing.md 3).
 * The amount is always recomputed server-side from the invoice balance; a
 * client-sent amount is ignored (SECURITY.md 7, checklist item 1).
 */
class PaymentService
{
    public function __construct(
        private PaymentDriver $driver,
        private AuditWriter $audit,
    ) {}

    public function checkout(Invoice $invoice, string $channel, ?string $callbackUrl, User $user): Payment
    {
        // Server-authoritative amount: the outstanding invoice balance in kobo.
        $amount = (int) $invoice->balance;

        $reference = 'cp_'.$invoice->id.'_'.Str::lower(Str::random(6));

        $payment = Payment::create([
            'estate_id' => $invoice->estate_id,
            'unit_id' => $invoice->unit_id,
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'reference' => $reference,
            'provider' => config('casapro.features.payments.driver', 'fake'),
            'channel' => $channel,
            'amount' => $amount,
            'status' => 'pending',
            'purpose' => 'invoice',
        ]);

        $authorizationUrl = null;

        if (in_array($channel, ['card', 'transfer'], true)) {
            $init = $this->driver->initializeTransaction(
                $invoice->estate_id,
                $user->email,
                $amount,
                ['payment_reference' => $reference, 'invoice_id' => $invoice->id, 'callback_url' => $callbackUrl],
            );

            $payment->forceFill([
                'provider_reference' => $init['reference'] ?? null,
                'authorization_url' => $channel === 'card' ? ($init['checkout_url'] ?? null) : null,
            ])->save();

            $authorizationUrl = $payment->authorization_url;
        }

        // Transfer channel surfaces the unit DVA for the resident to fund.
        $dva = null;
        if ($channel === 'transfer') {
            $va = VirtualAccount::where('unit_id', $invoice->unit_id)->first();
            $dva = $va ? [
                'bank_name' => $va->bank_name,
                'account_name' => $va->account_name,
                'account_number_mask' => $va->mask(),
            ] : null;
        }

        $this->audit->write(
            action: 'payment.checkout_initialized',
            estateId: $invoice->estate_id,
            actorId: $user->id,
            subjectType: Payment::class,
            subjectId: $payment->id,
            payload: ['invoice_id' => $invoice->id, 'amount' => $amount, 'channel' => $channel],
        );

        $payment->setAttribute('dva', $dva);
        $payment->setAttribute('authorization_url', $authorizationUrl);

        return $payment;
    }
}
