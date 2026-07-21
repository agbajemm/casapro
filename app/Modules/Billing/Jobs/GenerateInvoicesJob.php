<?php

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Models\BillingCycle;
use App\Modules\Billing\Services\InvoiceGenerationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Queued fan-out of a billing cycle into per-unit invoices (billing.md 2). Slow
 * work is queued per B2 laws; the endpoint returns a run id immediately.
 */
class GenerateInvoicesJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $cycleId) {}

    public function handle(InvoiceGenerationService $service): void
    {
        $cycle = BillingCycle::withoutEstateScope()->find($this->cycleId);

        if (! $cycle) {
            return;
        }

        $service->generate($cycle);
    }
}
