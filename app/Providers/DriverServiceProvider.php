<?php

namespace App\Providers;

use App\Modules\Payments\Drivers\PaystackDriver;
use App\Modules\Push\Drivers\FcmPushDriver;
use App\Support\Drivers\Fakes\FakeIdentityDriver;
use App\Support\Drivers\Fakes\FakeMessageChannelDriver;
use App\Support\Drivers\Fakes\FakePaymentDriver;
use App\Support\Drivers\Fakes\FakePushDriver;
use App\Support\Drivers\Fakes\FakeVendingDriver;
use App\Support\Drivers\IdentityDriver;
use App\Support\Drivers\MessageChannelDriver;
use App\Support\Drivers\PaymentDriver;
use App\Support\Drivers\PushDriver;
use App\Support\Drivers\VendingDriver;
use Illuminate\Support\ServiceProvider;

/**
 * Binds external-service driver interfaces (PLAYBOOK Section 2.8, 2.11).
 * Default is always the fake: the platform runs with zero external keys.
 * Real drivers register themselves here (orchestrator-owned) as they land.
 */
class DriverServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentDriver::class, fn () => match (config('casapro.features.payments.driver')) {
            'paystack' => $this->app->make(PaystackDriver::class),
            default => new FakePaymentDriver,
        });

        $this->app->singleton(PushDriver::class, fn () => match (config('casapro.features.push.driver')) {
            'fcm' => $this->app->make(FcmPushDriver::class),
            default => new FakePushDriver,
        });

        $this->app->singleton(MessageChannelDriver::class, fn () => match (config('casapro.features.messaging.driver')) {
            default => new FakeMessageChannelDriver,
        });

        $this->app->singleton(VendingDriver::class, fn () => match (config('casapro.features.vending.driver')) {
            default => new FakeVendingDriver,
        });

        $this->app->singleton(IdentityDriver::class, fn () => match (config('casapro.features.identity.driver')) {
            default => new FakeIdentityDriver,
        });
    }
}
