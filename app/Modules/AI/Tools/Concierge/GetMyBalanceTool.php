<?php

namespace App\Modules\AI\Tools\Concierge;

use App\Models\User;
use App\Modules\AI\Contracts\BillingBalances;
use App\Modules\AI\Contracts\OccupancyResolver;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Tools\Tool;

/**
 * get_my_balance (PLAYBOOK 7 feature 1). Read-only. Money-moving intents never
 * execute: the pay deep link is returned so the resident taps to pay.
 */
class GetMyBalanceTool extends Tool
{
    public function __construct(
        private OccupancyResolver $occupancy,
        private BillingBalances $billing,
    ) {}

    public function name(): string
    {
        return 'get_my_balance';
    }

    public function description(): string
    {
        return 'Get the current resident\'s own outstanding balance. Returns a payment link, never charges.';
    }

    public function schema(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
    }

    public function rules(): array
    {
        return [];
    }

    public function authorize(User $user, int $estateId): bool
    {
        return $this->occupancy->primaryUnitId($user, $estateId) !== null;
    }

    public function execute(User $user, int $estateId, array $input): ToolResult
    {
        $balance = $this->billing->balanceForCaller($user, $estateId);

        return ToolResult::ok(
            data: [
                'balance_kobo' => $balance['balance_kobo'],
                'currency' => $balance['currency'],
                'oldest_due_invoice_ref' => $balance['oldest_due_invoice_ref'],
            ],
            summary: 'Balance read',
            deepLink: $balance['pay_deep_link'] ?? null,
        );
    }
}
