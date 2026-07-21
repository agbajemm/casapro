<?php

namespace App\Modules\Deposits\Services;

use App\Models\User;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Core\Services\UploadService;
use App\Modules\Deposits\Events\DepositDeductionAdded;
use App\Modules\Deposits\Events\DepositHeld;
use App\Modules\Deposits\Events\DepositRefunded;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Deposits\Models\DepositDeduction;
use App\Modules\Deposits\Models\DepositRefund;
use App\Support\Drivers\PaymentDriver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deposit ledger operations (deposits.md M11). Double-entry invariant enforced:
 * collected = held = deducted + refunded + balance, no negative holds. Collect
 * and refund reuse the M4 payment rails; every money mutation is audited and
 * refunds are step-up gated (enforced in the controller).
 */
class DepositService
{
    private const EVIDENCE_SCOPE = 'inspection';

    public function __construct(
        private AuditWriter $audit,
        private AutomationDispatcher $dispatcher,
        private PaymentDriver $payments,
        private UploadService $uploads,
    ) {}

    /** Charge the deposit via the M4 rails. Idempotent (status guard + key). */
    public function collect(Deposit $deposit, string $email): array
    {
        if (in_array($deposit->status, ['held', 'refunded'], true)) {
            return [
                'deposit_id' => $deposit->id, 'status' => $deposit->status,
                'payment_reference' => $deposit->payment_reference, 'amount_kobo' => (int) $deposit->required_kobo,
            ];
        }

        $result = $this->payments->initializeTransaction(
            $deposit->estate_id, $email, (int) $deposit->required_kobo,
            ['purpose' => 'deposit', 'deposit_id' => $deposit->id],
        );

        $deposit->forceFill([
            'status' => 'collecting',
            'payment_reference' => $result['reference'] ?? null,
        ])->save();

        $this->audit->write(
            action: 'deposit.collect_initiated',
            estateId: $deposit->estate_id,
            actorId: auth()->id(),
            subjectType: Deposit::class,
            subjectId: $deposit->id,
            payload: ['reference' => $result['reference'] ?? null, 'amount_kobo' => (int) $deposit->required_kobo],
        );

        return [
            'deposit_id' => $deposit->id,
            'status' => 'collecting',
            'payment_reference' => $result['reference'] ?? null,
            'checkout_url' => $result['checkout_url'] ?? null,
            'amount_kobo' => (int) $deposit->required_kobo,
        ];
    }

    /** Move collected -> held once funds settle (webhook or manual). */
    public function hold(Deposit $deposit): Deposit
    {
        if ($deposit->status === 'held') {
            return $deposit;
        }

        $deposit->forceFill([
            'status' => 'held',
            'collected_kobo' => $deposit->required_kobo,
            'held_kobo' => $deposit->required_kobo,
            'collected_at' => $deposit->collected_at ?? now(),
            'held_at' => now(),
        ])->save();

        $this->dispatcher->dispatch(new DepositHeld($deposit->estate_id, ['deposit_id' => $deposit->id]));

        return $deposit;
    }

    /**
     * Add an itemized deduction with evidence. Idempotent on create (key). Only
     * while held; never drives held negative.
     *
     * @param  array{reason:string, amount_kobo:int, evidence_upload_tokens?:array, inspection_id?:int}  $data
     */
    public function addDeduction(Deposit $deposit, array $data, User $actor): DepositDeduction
    {
        if ($deposit->status !== 'held') {
            throw ValidationException::withMessages(['deposit' => 'Deductions are only allowed while the deposit is held.']);
        }

        $amount = (int) $data['amount_kobo'];
        $projected = (int) $deposit->deducted_kobo + $amount + (int) $deposit->refunded_kobo;
        if ($projected > (int) $deposit->held_kobo) {
            throw ValidationException::withMessages(['amount_kobo' => 'Deduction exceeds the held balance.']);
        }

        return DB::transaction(function () use ($deposit, $data, $actor, $amount) {
            $evidence = [];
            foreach ($data['evidence_upload_tokens'] ?? [] as $token) {
                $row = $this->uploads->consume($actor, $token, self::EVIDENCE_SCOPE);
                $evidence[] = ['path' => $row->stored_path, 'kind' => 'photo'];
            }

            $deduction = DepositDeduction::create([
                'estate_id' => $deposit->estate_id,
                'deposit_id' => $deposit->id,
                'inspection_id' => $data['inspection_id'] ?? null,
                'reason' => $data['reason'],
                'amount_kobo' => $amount,
                'evidence' => $evidence,
                'created_by' => $actor->id,
            ]);

            $deposit->forceFill(['deducted_kobo' => (int) $deposit->deducted_kobo + $amount])->save();

            $this->audit->write(
                action: 'deposit.deduction_added',
                estateId: $deposit->estate_id,
                actorId: $actor->id,
                subjectType: Deposit::class,
                subjectId: $deposit->id,
                payload: ['deduction_id' => $deduction->id, 'amount_kobo' => $amount, 'reason' => $data['reason']],
            );

            $this->dispatcher->dispatch(new DepositDeductionAdded($deposit->estate_id, [
                'deposit_id' => $deposit->id, 'amount_kobo' => $amount,
            ]));

            return $deduction;
        });
    }

    public function deleteDeduction(Deposit $deposit, DepositDeduction $deduction): void
    {
        if ($deposit->status !== 'held') {
            throw ValidationException::withMessages(['deposit' => 'Deductions can only be removed while the deposit is held.']);
        }

        DB::transaction(function () use ($deposit, $deduction) {
            $deposit->forceFill(['deducted_kobo' => max(0, (int) $deposit->deducted_kobo - (int) $deduction->amount_kobo)])->save();
            $deduction->delete();
        });
    }

    /**
     * Refund via transfer or a manual mark. Amount is recomputed server-side and
     * capped at the refundable balance. Step-up is enforced in the controller.
     *
     * @param  array{method:string, amount_kobo?:int, payout_account_id?:int, note?:string}  $data
     */
    public function refund(Deposit $deposit, array $data, User $actor): DepositRefund
    {
        $refundable = $deposit->refundableKobo();
        $amount = (int) ($data['amount_kobo'] ?? $refundable);

        if ($amount <= 0 || $amount > $refundable) {
            throw ValidationException::withMessages(['amount_kobo' => 'Refund exceeds the refundable balance.']);
        }

        return DB::transaction(function () use ($deposit, $data, $actor, $amount) {
            $method = $data['method'] === 'manual' ? 'manual' : 'transfer';
            $reference = null;

            if ($method === 'transfer') {
                $result = $this->payments->transfer(
                    $deposit->estate_id,
                    ['payout_account_id' => $data['payout_account_id'] ?? null],
                    $amount,
                    'Deposit refund #'.$deposit->id,
                );
                $reference = $result['reference'] ?? null;
            }

            $refund = DepositRefund::create([
                'estate_id' => $deposit->estate_id,
                'deposit_id' => $deposit->id,
                'method' => $method,
                'amount_kobo' => $amount,
                'payout_account_id' => $data['payout_account_id'] ?? null,
                'refund_reference' => $reference,
                'note' => $data['note'] ?? null,
                'status' => 'success',
                'approved_by' => $actor->id,
                'refunded_at' => now(),
            ]);

            $newRefunded = (int) $deposit->refunded_kobo + $amount;
            $deposit->forceFill([
                'refunded_kobo' => $newRefunded,
                'status' => 'refunded',
                'refunded_at' => now(),
            ])->save();

            $this->audit->write(
                action: 'deposit.refunded',
                estateId: $deposit->estate_id,
                actorId: $actor->id,
                subjectType: Deposit::class,
                subjectId: $deposit->id,
                payload: ['refund_id' => $refund->id, 'method' => $method, 'amount_kobo' => $amount],
            );

            $this->dispatcher->dispatch(new DepositRefunded($deposit->estate_id, [
                'deposit_id' => $deposit->id, 'amount_kobo' => $amount, 'method' => $method,
            ]));

            return $refund;
        });
    }

    /** Both-sides statement: identical figures and evidence regardless of caller. */
    public function statement(Deposit $deposit): array
    {
        $deductions = $deposit->deductions()->orderBy('id')->get()->map(fn (DepositDeduction $d) => [
            'reason' => $d->reason,
            'amount_kobo' => (int) $d->amount_kobo,
            'evidence_count' => count($d->evidence ?? []),
        ])->all();

        $timeline = [];
        if ($deposit->collected_at) {
            $timeline[] = ['at' => $deposit->collected_at->toIso8601String(), 'event' => 'collected'];
        }
        foreach ($deposit->deductions()->orderBy('id')->get() as $d) {
            $timeline[] = ['at' => $d->created_at->toIso8601String(), 'event' => 'deduction_added'];
        }
        if ($deposit->refunded_at) {
            $timeline[] = ['at' => $deposit->refunded_at->toIso8601String(), 'event' => 'refunded'];
        }

        return [
            'deposit_id' => $deposit->id,
            'required_kobo' => (int) $deposit->required_kobo,
            'collected_kobo' => (int) $deposit->collected_kobo,
            'held_kobo' => (int) $deposit->held_kobo,
            'deductions' => $deductions,
            'deducted_kobo' => (int) $deposit->deducted_kobo,
            'refunded_kobo' => (int) $deposit->refunded_kobo,
            'balance_kobo' => $deposit->refundableKobo(),
            'sides' => ['estate_view' => true, 'resident_view' => true],
            'timeline' => $timeline,
        ];
    }
}
