<?php

namespace App\Modules\Payments\Support;

use App\Modules\AI\Contracts\ArrearsProvider;
use App\Modules\AI\Contracts\BillingBalances;
use App\Modules\AI\Contracts\MeterReadings;
use App\Modules\Billing\Models\BillingCycle;
use App\Modules\Billing\Models\BillingPlan;
use App\Modules\Billing\Models\DunningMessage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Levy;
use App\Modules\Billing\Models\LevyPledge;
use App\Modules\Billing\Models\PayoutAccount;
use App\Modules\Billing\Models\PenaltyRule;
use App\Modules\Billing\Models\Wallet;
use App\Modules\Billing\Policies\BillingCyclePolicy;
use App\Modules\Billing\Policies\BillingPlanPolicy;
use App\Modules\Billing\Policies\DunningPolicy;
use App\Modules\Billing\Policies\InvoicePolicy;
use App\Modules\Billing\Policies\LevyPolicy;
use App\Modules\Billing\Policies\PayoutAccountPolicy;
use App\Modules\Billing\Policies\PenaltyRulePolicy;
use App\Modules\Billing\Policies\PledgePolicy;
use App\Modules\Billing\Policies\WalletPolicy;
use App\Modules\Billing\Services\ArrearsProviderAdapter;
use App\Modules\Billing\Services\BillingBalancesAdapter;
use App\Modules\Core\Automation\ScheduleRegistrar;
use App\Modules\Core\Models\PersonalAccessToken;
use App\Modules\Payments\Drivers\PaystackDriver;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Policies\PaymentPolicy;
use App\Modules\Utilities\Contracts\MeterVisionService;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterReading;
use App\Modules\Utilities\Models\MeterSnap;
use App\Modules\Utilities\Models\VendTransaction;
use App\Modules\Utilities\Policies\ConsumptionPolicy;
use App\Modules\Utilities\Policies\MeterPolicy;
use App\Modules\Utilities\Policies\MeterReadingPolicy;
use App\Modules\Utilities\Policies\MeterSnapPolicy;
use App\Modules\Utilities\Policies\VendPolicy;
use App\Modules\Utilities\Services\FakeMeterVisionService;
use App\Modules\Utilities\Services\MeterReadingsConsumer;
use App\Support\Drivers\PaymentDriver;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

/**
 * One-time boot wiring for the B2 modules, invoked from each module api.php.
 * Idempotent: guarded so it runs once regardless of module load order. Keeps all
 * cross-cutting registration (throttles, policies, seam bindings, the Paystack
 * driver flag override, schedule jobs) in a single reviewable place, none of it
 * touching orchestrator-owned config or shared routes.
 */
class ModuleBootstrap
{
    private static bool $scheduleRegistered = false;

    public static function boot(): void
    {
        // Per-app-instance guard: the container is rebuilt between tests, so
        // limiters/policies/bindings must re-register on each new container. A
        // static guard would wrongly skip them on the second test. The three
        // module api.php calls within one app instance are still deduped here.
        if (app()->bound('casapro.b2.booted')) {
            return;
        }
        app()->instance('casapro.b2.booted', true);

        RateLimiters::register();
        self::registerTokenModel();
        self::registerPolicies();
        self::bindSeams();
        self::bindPaymentDriver();

        // Schedule jobs push onto a process-global registry (ScheduleRegistrar),
        // so register them only once per process to avoid accumulation.
        if (! self::$scheduleRegistered) {
            self::$scheduleRegistered = true;
            self::registerSchedule();
        }
    }

    private static function registerTokenModel(): void
    {
        // Ensure the acting token exposes the step-up / impersonation helpers B2
        // relies on (SECURITY.md 3). Idempotent with B1's own registration.
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }

    private static function registerPolicies(): void
    {
        $map = [
            BillingPlan::class => BillingPlanPolicy::class,
            BillingCycle::class => BillingCyclePolicy::class,
            Invoice::class => InvoicePolicy::class,
            Levy::class => LevyPolicy::class,
            LevyPledge::class => PledgePolicy::class,
            Wallet::class => WalletPolicy::class,
            PenaltyRule::class => PenaltyRulePolicy::class,
            PayoutAccount::class => PayoutAccountPolicy::class,
            DunningMessage::class => DunningPolicy::class,
            Payment::class => PaymentPolicy::class,
            Meter::class => MeterPolicy::class,
            MeterReading::class => MeterReadingPolicy::class,
            MeterSnap::class => MeterSnapPolicy::class,
            VendTransaction::class => VendPolicy::class,
        ];

        foreach ($map as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // Consumption has no model of its own; expose its abilities as gates.
        Gate::define('consumption.view', [ConsumptionPolicy::class, 'view']);
        Gate::define('consumption.viewOwn', [ConsumptionPolicy::class, 'viewOwn']);
    }

    private static function bindSeams(): void
    {
        // B2 provides the real implementations of B6's read seams over Billing and
        // the vision consumer over Utilities, overriding B6's placeholder stubs.
        app()->bind(BillingBalances::class, BillingBalancesAdapter::class);
        app()->bind(ArrearsProvider::class, ArrearsProviderAdapter::class);
        app()->bind(MeterReadings::class, MeterReadingsConsumer::class);

        // The degradable Meter Snap seam defaults to the fake (disabled with no
        // AI key). B6 binds the real vision service later.
        app()->bindIf(MeterVisionService::class, FakeMeterVisionService::class);
    }

    private static function bindPaymentDriver(): void
    {
        // PaystackDriver is selected only by the PAYMENT_DRIVER flag; FakeDriver
        // (bound by the orchestrator DriverServiceProvider) stays the default so
        // tests and zero-key dev stay green.
        if (config('casapro.features.payments.driver') === 'paystack') {
            app()->singleton(PaymentDriver::class, fn () => new PaystackDriver);
        }
    }

    private static function registerSchedule(): void
    {
        // Recurring jobs land behind flags; the orchestrator wires the single
        // ScheduleRegistrar loader (B1). See docs/qa/REQUESTS.md.
        ScheduleRegistrar::register(function (Schedule $schedule): void {
            if (config('casapro.features.billing.generation_enabled', false)) {
                $schedule->command('billing:generate')->dailyAt('01:00')->timezone('Africa/Lagos');
            }
            if (config('casapro.features.billing.dunning_enabled', false)) {
                $schedule->command('dunning:advance')->dailyAt('07:00')->timezone('Africa/Lagos');
            }
        });
    }
}
