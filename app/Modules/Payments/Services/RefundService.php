<?php

namespace App\Modules\Payments\Services;

use App\Models\User;
use App\Modules\Billing\Events\RefundIssued;
use App\Modules\Billing\Models\PayoutAccount;
use App\Modules\Billing\Services\WalletService;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\Refund;
use App\Support\Drivers\PaymentDriver;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Issues a refund against a settled payment. Sits behind an approval gate plus
 * step-up (SECURITY.md 3, enforced by RequireStepUp middleware on the route). The
 * transfer runs through the PaymentDriver to a step-up-gated payout account; a
 * successful refund posts a wallet debit and audits (checklist items 5, 18).
 */
class RefundService
{
    public function __construct(
        private PaymentDriver $driver,
        private WalletService $wallets,
        private AuditWriter $audit,
        private AutomationDispatcher $dispatcher,
    ) {}

    public function refund(Payment $payment, int $amountKobo, ?string $reason, ?PayoutAccount $payoutAccount, User $approver): Refund
    {
        if ($payment->status !== 'success') {
            throw new RuntimeException('payment_not_refundable');
        }

        if ($amountKobo <= 0 || $amountKobo > $payment->refundableAmount()) {
            throw new RuntimeException('invalid_refund_amount');
        }

        return DB::transaction(function () use ($payment, $amountKobo, $reason, $payoutAccount, $approver) {
            $recipient = $payoutAccount ? [
                'account_name' => $payoutAccount->account_name,
                'account_number' => $payoutAccount->account_number,
                'bank_code' => $payoutAccount->bank_code,
            ] : [];

            $transfer = $this->driver->transfer(
                $payment->estate_id,
                $recipient,
                $amountKobo,
                $reason ?? 'Refund for payment '.$payment->reference,
            );

            $refund = Refund::create([
                'estate_id' => $payment->estate_id,
                'payment_id' => $payment->id,
                'payout_account_id' => $payoutAccount?->id,
                'amount' => $amountKobo,
                'reason' => $reason,
                'status' => ($transfer['status'] ?? 'pending') === 'success' ? 'success' : 'pending',
                'provider_reference' => $transfer['reference'] ?? null,
                'approved_by' => $approver->id,
                'processed_at' => now(),
            ]);

            $newRefunded = (int) $payment->amount_refunded + $amountKobo;
            $payment->forceFill([
                'amount_refunded' => $newRefunded,
                'status' => $newRefunded >= (int) $payment->amount ? 'refunded' : 'partially_refunded',
            ])->save();

            if ($payment->unit_id) {
                $wallet = $this->wallets->forUnit($payment->estate_id, $payment->unit_id);
                $this->wallets->debit($wallet, $amountKobo, 'refund:'.$refund->id);
            }

            $this->audit->write(
                action: 'payment.refunded',
                estateId: $payment->estate_id,
                actorId: $approver->id,
                subjectType: Refund::class,
                subjectId: $refund->id,
                payload: ['payment_id' => $payment->id, 'amount' => $amountKobo],
            );

            $this->dispatcher->dispatch(new RefundIssued($payment->estate_id, [
                'payment_id' => $payment->id,
                'amount' => $amountKobo,
                'approver' => $approver->id,
            ]));

            return $refund;
        });
    }
}
