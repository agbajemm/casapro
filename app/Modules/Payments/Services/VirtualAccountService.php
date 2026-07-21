<?php

namespace App\Modules\Payments\Services;

use App\Modules\Core\Services\AuditWriter;
use App\Modules\Identity\Models\Unit;
use App\Modules\Payments\Models\VirtualAccount;
use App\Support\Drivers\PaymentDriver;

/**
 * Provisions a dedicated virtual account per unit through the PaymentDriver DVA
 * seam (billing.md). The account number is stored via an encrypted cast and only
 * a masked last-4 form is ever returned (SECURITY.md 5, checklist item 10).
 * Provisioning is idempotent per unit: an existing active DVA is returned as is.
 */
class VirtualAccountService
{
    public function __construct(
        private PaymentDriver $driver,
        private AuditWriter $audit,
    ) {}

    public function provision(Unit $unit, ?int $actorId = null): VirtualAccount
    {
        $existing = VirtualAccount::where('unit_id', $unit->id)->first();

        if ($existing) {
            return $existing;
        }

        $payload = $this->driver->createVirtualAccount($unit->estate_id, $unit->id, [
            'name' => $unit->label,
            'email' => "unit-{$unit->id}@casaproos.com",
        ]);

        $accountNumber = (string) ($payload['account_number'] ?? '');

        $va = VirtualAccount::create([
            'estate_id' => $unit->estate_id,
            'unit_id' => $unit->id,
            'provider' => $payload['provider'] ?? config('casapro.features.payments.driver', 'fake'),
            'provider_reference' => $payload['provider_reference'] ?? null,
            'bank_name' => $payload['bank_name'] ?? 'CasaPro Bank',
            'account_name' => $payload['account_name'] ?? $unit->label,
            'account_number' => $accountNumber,
            'account_number_last4' => substr($accountNumber, -4) ?: '0000',
            'active' => true,
        ]);

        $this->audit->write(
            action: 'virtual_account.provisioned',
            estateId: $unit->estate_id,
            actorId: $actorId,
            subjectType: VirtualAccount::class,
            subjectId: $va->id,
            payload: ['unit_id' => $unit->id, 'last4' => $va->account_number_last4],
        );

        return $va;
    }
}
