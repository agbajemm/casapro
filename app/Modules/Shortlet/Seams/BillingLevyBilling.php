<?php

namespace App\Modules\Shortlet\Seams;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Services\WalletService;
use Illuminate\Support\Facades\DB;

/**
 * Real LevyBilling over B2 Billing (integration adapter). B5 computes the shortlet
 * levy server-side in kobo; this raises the line against the host unit exactly as
 * B2 does for a service charge: an invoice + a single invoice_item, then a wallet
 * debit so arrears stays the ledger truth (billing.md, InvoiceGenerationService).
 * No public B2 service exists for an ad-hoc host-unit levy, so the adapter composes
 * B2's own models and WalletService rather than touching B2 code.
 */
class BillingLevyBilling implements LevyBilling
{
    public function __construct(private WalletService $wallets) {}

    public function billHostUnitLevy(int $estateId, int $unitId, int $bookingId, int $perNightKobo, int $nights, int $totalKobo): array
    {
        return DB::transaction(function () use ($estateId, $unitId, $bookingId, $perNightKobo, $nights, $totalKobo) {
            $invoice = Invoice::create([
                'estate_id' => $estateId,
                'unit_id' => $unitId,
                'status' => 'issued',
                'amount' => $totalKobo,
                'balance' => $totalKobo,
                'issued_at' => now(),
                'due_at' => now()->addDays(14),
            ]);

            InvoiceItem::create([
                'estate_id' => $estateId,
                'invoice_id' => $invoice->id,
                'label' => 'Shortlet levy ('.$nights.' night'.($nights === 1 ? '' : 's').', booking #'.$bookingId.')',
                'basis' => 'fixed',
                'quantity' => $nights,
                'unit_price' => $perNightKobo,
                'amount' => $totalKobo,
            ]);

            // Post the charge to the double-entry unit wallet (arrears truth).
            $wallet = $this->wallets->forUnit($estateId, $unitId);
            $this->wallets->debit($wallet, $totalKobo, 'shortlet_levy:'.$bookingId, ['booking_id' => $bookingId]);

            return [
                'reference' => 'inv_'.$invoice->id,
                'total_kobo' => $totalKobo,
            ];
        });
    }
}
