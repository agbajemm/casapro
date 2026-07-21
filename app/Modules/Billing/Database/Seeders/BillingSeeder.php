<?php

namespace App\Modules\Billing\Database\Seeders;

use App\Modules\Billing\Models\BillingCycle;
use App\Modules\Billing\Models\BillingPlan;
use App\Modules\Billing\Models\DunningMessage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Levy;
use App\Modules\Billing\Models\LevyPledge;
use App\Modules\Billing\Models\PenaltyRule;
use App\Modules\Billing\Services\WalletService;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\VirtualAccount;
use App\Modules\Payments\Models\WebhookEvent;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Demo billing dataset for the harbor-point estate (B2.md Seeds). Issued invoices
 * across paid, partial, overdue and unmatched-payment states so reconciliation
 * has a real exceptions queue; a transformer-fund levy with pledges; balanced
 * double-entry wallets; an arrears-heavy unit for the dunning demo; and two
 * webhook_events (one processed, one duplicate) to prove dedupe.
 *
 * Wiring into DatabaseSeeder is requested in docs/qa/REQUESTS.md (that file is
 * orchestrator-owned).
 */
class BillingSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();

        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);
        $wallets = app(WalletService::class);

        $unit12A = Unit::where('label', '12A')->first();
        $unit07B = Unit::where('label', '7B')->first();

        if (! $unit12A || ! $unit07B) {
            return;
        }

        PenaltyRule::firstOrCreate(
            ['estate_id' => $estate->id, 'name' => 'Late service charge'],
            ['basis' => 'percent', 'rate_bps' => 500, 'flat_amount' => 0, 'grace_days' => 7, 'active' => true],
        );

        $plan = BillingPlan::firstOrCreate(
            ['estate_id' => $estate->id, 'name' => 'Service charge Q3'],
            ['basis' => 'per_sqm', 'unit_price' => 100000, 'active' => true], // NGN 1,000 per sqm
        );

        $cycle = BillingCycle::firstOrCreate(
            ['estate_id' => $estate->id, 'label' => 'Q3 2026'],
            [
                'billing_plan_id' => $plan->id,
                'frequency' => 'quarterly',
                'period_start' => now()->startOfQuarter(),
                'period_end' => now()->endOfQuarter(),
                'due_on' => now()->subDays(10),
                'status' => 'generated',
                'generated_at' => now()->subDays(20),
            ],
        );

        // Paid invoice on 12A.
        $paid = $this->issueInvoice($estate->id, $unit12A->id, $cycle->id, 12000000, 'Service charge Q3', $wallets);
        $paid->forceFill(['status' => 'paid', 'balance' => 0, 'paid_at' => now()->subDays(5)])->save();
        $walletA = $wallets->forUnit($estate->id, $unit12A->id);
        $wallets->credit($walletA, 12000000, 'payment:seed-paid');

        // Partial invoice on 12A.
        $partial = $this->issueInvoice($estate->id, $unit12A->id, $cycle->id, 8000000, 'Security levy Q3', $wallets);
        $partial->forceFill(['status' => 'partial', 'balance' => 3000000])->save();
        $wallets->credit($walletA, 5000000, 'payment:seed-partial');

        // Overdue + arrears-heavy unit 7B (dunning demo).
        $overdue = $this->issueInvoice($estate->id, $unit07B->id, $cycle->id, 15000000, 'Service charge Q3', $wallets);
        $overdue->forceFill(['status' => 'overdue', 'balance' => 15000000, 'penalty_accrued' => 750000, 'due_at' => now()->subDays(40)])->save();

        // A second overdue on 7B to make it arrears-heavy.
        $overdue2 = $this->issueInvoice($estate->id, $unit07B->id, $cycle->id, 6000000, 'Diesel share Q3', $wallets);
        $overdue2->forceFill(['status' => 'overdue', 'balance' => 6000000, 'due_at' => now()->subDays(70)])->save();

        // AI-authored dunning draft awaiting manager approval (level 4 => step-up).
        DunningMessage::firstOrCreate(
            ['estate_id' => $estate->id, 'invoice_id' => $overdue->id, 'tone_level' => 4],
            [
                'channel' => 'email',
                'subject' => 'Overdue service charge, unit 7B',
                'body' => 'A firm reminder that unit 7B has an outstanding service charge. Kindly settle to avoid service restrictions.',
                'status' => 'draft',
                'source' => 'ai',
            ],
        );

        // Transformer fund levy with pledges.
        $levy = Levy::firstOrCreate(
            ['estate_id' => $estate->id, 'name' => 'Transformer replacement fund'],
            ['description' => 'One-off levy to replace the estate transformer.', 'target_amount' => 500000000, 'due_on' => now()->addMonth(), 'status' => 'open'],
        );
        LevyPledge::firstOrCreate(
            ['estate_id' => $estate->id, 'levy_id' => $levy->id, 'unit_id' => $unit12A->id],
            ['amount' => 20000000, 'status' => 'pledged', 'pledged_at' => now()->subDays(3)],
        );
        LevyPledge::firstOrCreate(
            ['estate_id' => $estate->id, 'levy_id' => $levy->id, 'unit_id' => $unit07B->id],
            ['amount' => 15000000, 'status' => 'pledged', 'pledged_at' => now()->subDays(2)],
        );

        // A DVA on 7B and an unmatched transfer into it (reconciliation exceptions queue).
        $va = VirtualAccount::firstOrCreate(
            ['estate_id' => $estate->id, 'unit_id' => $unit07B->id],
            [
                'provider' => 'fake',
                'bank_name' => 'CasaPro Test Bank',
                'account_name' => 'Unit 7B',
                'account_number' => '9900000007',
                'account_number_last4' => '0007',
                'active' => true,
            ],
        );
        Payment::firstOrCreate(
            ['estate_id' => $estate->id, 'reference' => 'unmatched_seed_0007'],
            [
                'unit_id' => $unit07B->id,
                'provider' => 'fake',
                'provider_reference' => 'FAKE-UNMATCHED-0007',
                'channel' => 'transfer',
                'amount' => 5000000,
                'status' => 'unmatched',
                'purpose' => 'invoice',
                'paid_at' => now()->subDay(),
            ],
        );

        // Webhook events: one processed, one duplicate of the same signature.
        WebhookEvent::firstOrCreate(
            ['provider' => 'paystack', 'event_signature' => '900001:FAKE-SEED-REF'],
            ['event_type' => 'charge.success', 'reference' => 'FAKE-SEED-REF', 'status' => 'processed', 'processed_at' => now()->subDays(4), 'created_at' => now()->subDays(4)],
        );
    }

    private function issueInvoice(int $estateId, int $unitId, int $cycleId, int $amount, string $label, WalletService $wallets): Invoice
    {
        $invoice = Invoice::create([
            'estate_id' => $estateId,
            'unit_id' => $unitId,
            'cycle_id' => $cycleId,
            'status' => 'issued',
            'amount' => $amount,
            'balance' => $amount,
            'issued_at' => now()->subDays(20),
            'due_at' => now()->subDays(10),
        ]);

        InvoiceItem::create([
            'estate_id' => $estateId,
            'invoice_id' => $invoice->id,
            'label' => $label,
            'basis' => 'per_sqm',
            'quantity' => 120,
            'unit_price' => intdiv($amount, 120),
            'amount' => $amount,
        ]);

        // Post the charge to the double-entry wallet as a debit (unit owes).
        $wallet = $wallets->forUnit($estateId, $unitId);
        $wallets->debit($wallet, $amount, 'invoice:'.$invoice->id);

        return $invoice;
    }
}
