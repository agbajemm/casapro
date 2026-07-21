<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Events\InvoiceGenerated;
use App\Modules\Billing\Models\BillingCycle;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Fans a billing cycle out to per-unit invoices (billing.md 2). All amounts are
 * computed server-side from the plan basis; nothing is client supplied.
 *
 * - fixed: quantity 1 at the plan unit_price (kobo).
 * - per_sqm: quantity = rounded unit sqm at the plan unit_price per sqm.
 * - per_unit_type: only units matching the plan unit_type, quantity 1.
 *
 * Posting an invoice debits the unit wallet so arrears is always the ledger
 * truth. Idempotent per cycle: a unit already invoiced in the cycle is skipped.
 */
class InvoiceGenerationService
{
    public function __construct(
        private WalletService $wallets,
        private AutomationDispatcher $dispatcher,
        private TenantContext $tenant,
    ) {}

    public function generate(BillingCycle $cycle): int
    {
        $estate = Estate::findOrFail($cycle->estate_id);
        $this->tenant->set($estate);

        $plan = $cycle->plan;
        $created = 0;

        $units = Unit::query()->get();

        foreach ($units as $unit) {
            $line = $this->lineFor($plan, $unit);

            if ($line === null || $line['amount'] <= 0) {
                continue;
            }

            $already = Invoice::where('cycle_id', $cycle->id)->where('unit_id', $unit->id)->exists();

            if ($already) {
                continue;
            }

            DB::transaction(function () use ($cycle, $unit, $plan, $line, &$created) {
                $invoice = Invoice::create([
                    'estate_id' => $cycle->estate_id,
                    'unit_id' => $unit->id,
                    'cycle_id' => $cycle->id,
                    'status' => 'issued',
                    'amount' => $line['amount'],
                    'balance' => $line['amount'],
                    'issued_at' => now(),
                    'due_at' => $cycle->due_on?->copy()->startOfDay(),
                ]);

                InvoiceItem::create([
                    'estate_id' => $cycle->estate_id,
                    'invoice_id' => $invoice->id,
                    'label' => $plan->name.' ('.$cycle->label.')',
                    'basis' => $plan->basis,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'amount' => $line['amount'],
                ]);

                // Post the charge to the double-entry wallet as a debit (unit owes).
                $wallet = $this->wallets->forUnit($cycle->estate_id, $unit->id);
                $this->wallets->debit($wallet, $line['amount'], 'invoice:'.$invoice->id);

                $created++;

                $this->dispatcher->dispatch(new InvoiceGenerated($cycle->estate_id, [
                    'invoice_id' => $invoice->id,
                    'unit_id' => $unit->id,
                    'amount' => $line['amount'],
                    'due_at' => $invoice->due_at?->toIso8601String(),
                ]));
            });
        }

        $cycle->forceFill(['status' => 'generated', 'generated_at' => now()])->save();

        return $created;
    }

    /**
     * @return array{quantity:int, unit_price:int, amount:int}|null
     */
    private function lineFor($plan, Unit $unit): ?array
    {
        return match ($plan->basis) {
            'fixed' => [
                'quantity' => 1,
                'unit_price' => (int) $plan->unit_price,
                'amount' => (int) $plan->unit_price,
            ],
            'per_sqm' => (function () use ($plan, $unit) {
                $sqm = (int) round((float) ($unit->sqm ?? 0));

                return [
                    'quantity' => $sqm,
                    'unit_price' => (int) $plan->unit_price,
                    'amount' => $sqm * (int) $plan->unit_price,
                ];
            })(),
            'per_unit_type' => $unit->type === $plan->unit_type
                ? ['quantity' => 1, 'unit_price' => (int) $plan->unit_price, 'amount' => (int) $plan->unit_price]
                : null,
            default => null,
        };
    }
}
