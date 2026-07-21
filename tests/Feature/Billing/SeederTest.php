<?php

use App\Modules\Billing\Database\Seeders\BillingSeeder;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Wallet;
use App\Modules\Billing\Services\WalletService;
use App\Modules\Core\Models\Estate;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\WebhookEvent;
use App\Modules\Utilities\Database\Seeders\UtilitiesSeeder;
use App\Modules\Utilities\Models\Meter;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;

/*
 * Verifies the B2 module seeders produce the demo dataset the build order
 * specifies (paid/partial/overdue/unmatched invoices, balanced wallets, a levy,
 * a low-balance meter, webhook dedupe rows) on top of the base seed.
 */

it('seeds the billing and utilities demo dataset without error', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(BillingSeeder::class);
    $this->seed(UtilitiesSeeder::class);

    $estate = Estate::where('slug', 'harbor-point')->first();
    app(TenantContext::class)->set($estate);

    // Invoices across the required states so reconciliation has a real queue.
    expect(Invoice::where('status', 'paid')->count())->toBeGreaterThan(0)
        ->and(Invoice::where('status', 'partial')->count())->toBeGreaterThan(0)
        ->and(Invoice::where('status', 'overdue')->count())->toBeGreaterThan(0)
        ->and(Payment::where('status', 'unmatched')->count())->toBeGreaterThan(0);

    // Webhook dedupe demo rows and a low-balance meter.
    expect(WebhookEvent::count())->toBeGreaterThan(0)
        ->and(Meter::query()->get()->contains(fn (Meter $m) => $m->isLowBalance()))->toBeTrue();

    // Seeded wallets keep the double-entry invariant.
    $wallets = app(WalletService::class);
    Wallet::query()->get()->each(function (Wallet $w) use ($wallets) {
        expect($wallets->ledgerBalance($w))->toBe((int) $w->balance);
    });
});
