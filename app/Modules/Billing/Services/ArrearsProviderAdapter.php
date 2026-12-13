<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\ArrearsProvider;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Supplies open-arrears segments (age, amount, history) per estate, used to target
 * announcements and dunning at residents in arrears (billing.md 2).
 */
class ArrearsProviderAdapter implements ArrearsProvider
{
    /**
     * @return array<int, array{user_id:int, occupancy_id:?int, amount_kobo:int, days_overdue:int, invoice_ref:?string, payment_link:?string, history_summary:string}>
     */
    public function openArrears(int $estateId): array
    {
        $invoices = Invoice::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('balance', '>', 0)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->orderBy('due_at')
            ->get();

        $segments = [];

        foreach ($invoices as $invoice) {
            $occupancy = UnitOccupancy::where('estate_id', $estateId)
                ->where('unit_id', $invoice->unit_id)
                ->where('status', 'active')
                ->orderByRaw("CASE role WHEN 'owner' THEN 0 WHEN 'tenant' THEN 1 ELSE 2 END")
                ->first();

            $daysOverdue = (int) $invoice->due_at->diffInDays(now());

            $segments[] = [
                'user_id' => (int) ($occupancy->user_id ?? 0),
                'occupancy_id' => $occupancy?->id,
                'amount_kobo' => (int) $invoice->balance,
                'days_overdue' => $daysOverdue,
                'invoice_ref' => 'invoice:'.$invoice->id,
                'payment_link' => '/pay/invoice/'.$invoice->id,
                'history_summary' => "Invoice #{$invoice->id} outstanding {$daysOverdue} days.",
            ];
        }

        return $segments;
    }
}
