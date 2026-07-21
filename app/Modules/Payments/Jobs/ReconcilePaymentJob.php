<?php

namespace App\Modules\Payments\Jobs;

use App\Modules\Payments\Models\WebhookEvent;
use App\Modules\Payments\Services\ReconciliationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Durably enqueued reconciliation (SECURITY.md 9 step 6). The webhook receiver
 * responds 200 fast after enqueue; the match, wallet credit, receipt, arrears
 * recalc and block lift run here.
 */
class ReconcilePaymentJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{reference?:string, account_number?:string, amount?:int}  $event
     */
    public function __construct(public array $event, public ?int $webhookEventId = null) {}

    public function handle(ReconciliationService $service): void
    {
        $outcome = $service->reconcile($this->event);

        if ($this->webhookEventId) {
            WebhookEvent::where('id', $this->webhookEventId)->update([
                'status' => 'processed',
                'processed_at' => now(),
            ]);
        }
    }
}
