<?php

namespace App\Modules\Utilities\Services;

use App\Models\User;
use App\Modules\Billing\Services\WalletService;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Payments\Models\Payment;
use App\Modules\Utilities\Events\VendCompleted;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\VendTransaction;
use App\Support\Drivers\PaymentDriver;
use App\Support\Drivers\VendingDriver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Prepaid vending (utilities.md 3). Amounts are server-priced integer kobo and
 * ride the same PaymentDriver rails as M4. A wallet-channel vend debits the
 * double-entry unit wallet and returns a completed STS token; a card/transfer
 * vend initializes a driver transaction and returns pending.
 */
class VendService
{
    public function __construct(
        private VendingDriver $vending,
        private PaymentDriver $payments,
        private WalletService $wallets,
        private AutomationDispatcher $dispatcher,
        private AuditWriter $audit,
    ) {}

    public function vend(Meter $meter, int $amountKobo, string $channel, User $user): VendTransaction
    {
        if ($amountKobo <= 0) {
            throw new RuntimeException('Vend amount must be positive kobo.');
        }

        $reference = 'vnd_'.$meter->id.'_'.Str::lower(Str::random(6));

        return match ($channel) {
            'wallet' => $this->vendFromWallet($meter, $amountKobo, $reference, $user),
            'card', 'transfer' => $this->vendViaCheckout($meter, $amountKobo, $channel, $reference, $user),
            default => throw new RuntimeException("Unknown vend channel: {$channel}."),
        };
    }

    private function vendFromWallet(Meter $meter, int $amountKobo, string $reference, User $user): VendTransaction
    {
        $wallet = $this->wallets->forUnit($meter->estate_id, (int) $meter->unit_id);

        $available = (int) $wallet->balance - (int) $wallet->hold;
        if ($available < $amountKobo) {
            throw new RuntimeException('insufficient_wallet_balance');
        }

        return DB::transaction(function () use ($meter, $amountKobo, $reference, $user, $wallet) {
            $this->wallets->debit($wallet, $amountKobo, 'vend:'.$reference);

            $result = $this->vending->vend($meter->meter_number, $amountKobo, ['reference' => $reference]);

            $meter->forceFill(['balance' => (int) $meter->balance + $amountKobo])->save();

            $vend = VendTransaction::create([
                'estate_id' => $meter->estate_id,
                'meter_id' => $meter->id,
                'user_id' => $user->id,
                'reference' => $reference,
                'channel' => 'wallet',
                'amount' => $amountKobo,
                'units' => $result['units'] ?? 0,
                'token' => $result['token'] ?? null,
                'status' => 'completed',
            ]);

            $this->audit->write(
                action: 'vend.completed',
                estateId: $meter->estate_id,
                actorId: $user->id,
                subjectType: VendTransaction::class,
                subjectId: $vend->id,
                payload: ['meter_id' => $meter->id, 'amount' => $amountKobo, 'channel' => 'wallet'],
            );

            $this->dispatcher->dispatch(new VendCompleted($meter->estate_id, [
                'vend_id' => $vend->id,
                'meter_id' => $meter->id,
                'amount' => $amountKobo,
                'units' => (float) ($result['units'] ?? 0),
            ]));

            return $vend;
        });
    }

    private function vendViaCheckout(Meter $meter, int $amountKobo, string $channel, string $reference, User $user): VendTransaction
    {
        $init = $this->payments->initializeTransaction(
            $meter->estate_id,
            $user->email,
            $amountKobo,
            ['vend_reference' => $reference, 'meter_id' => $meter->id],
        );

        $payment = Payment::create([
            'estate_id' => $meter->estate_id,
            'unit_id' => $meter->unit_id,
            'user_id' => $user->id,
            'reference' => $reference,
            'provider' => config('casapro.features.payments.driver', 'fake'),
            'provider_reference' => $init['reference'] ?? null,
            'channel' => $channel,
            'amount' => $amountKobo,
            'status' => 'pending',
            'purpose' => 'vend',
            'authorization_url' => $init['checkout_url'] ?? null,
        ]);

        $vend = VendTransaction::create([
            'estate_id' => $meter->estate_id,
            'meter_id' => $meter->id,
            'payment_id' => $payment->id,
            'user_id' => $user->id,
            'reference' => $reference,
            'channel' => $channel,
            'amount' => $amountKobo,
            'units' => 0,
            'status' => 'pending',
        ]);

        $vend->setAttribute('authorization_url', $payment->authorization_url);

        return $vend;
    }
}
