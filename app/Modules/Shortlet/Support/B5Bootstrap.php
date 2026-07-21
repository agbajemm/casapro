<?php

namespace App\Modules\Shortlet\Support;

use App\Modules\AI\Contracts\DocumentIntakeConsumer;
use App\Modules\AI\Contracts\InspectionReports;
use App\Modules\AI\Contracts\OwnerReports;
use App\Modules\Core\Models\PersonalAccessToken;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Deposits\Models\Inspection;
use App\Modules\Deposits\Policies\DepositPolicy;
use App\Modules\Deposits\Policies\InspectionPolicy;
use App\Modules\Deposits\Services\InspectionReportsWriter;
use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Diaspora\Policies\OwnerReportPolicy;
use App\Modules\Diaspora\Seams\Fakes\FakeUnitTickets;
use App\Modules\Diaspora\Seams\UnitTickets;
use App\Modules\Diaspora\Services\OwnerReportsWriter;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Models\ShortletListing;
use App\Modules\Shortlet\Policies\BookingPolicy;
use App\Modules\Shortlet\Policies\ShortletListingPolicy;
use App\Modules\Shortlet\Seams\Fakes\FakeGateCodeMinter;
use App\Modules\Shortlet\Seams\Fakes\FakeLevyBilling;
use App\Modules\Shortlet\Seams\Fakes\FakeStayerBadgeIssuer;
use App\Modules\Shortlet\Seams\Fakes\FakeTurnoverTickets;
use App\Modules\Shortlet\Seams\Fakes\FakeWifiCardIssuer;
use App\Modules\Shortlet\Seams\GateCodeMinter;
use App\Modules\Shortlet\Seams\LevyBilling;
use App\Modules\Shortlet\Seams\StayerBadgeIssuer;
use App\Modules\Shortlet\Seams\TurnoverTickets;
use App\Modules\Shortlet\Seams\WifiCardIssuer;
use App\Modules\Shortlet\Services\DocumentIntakeDrafter;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

/**
 * One-time boot wiring for the B5 modules, invoked from each module api.php.
 * Idempotent (guarded per app instance, since the container is rebuilt between
 * tests). Keeps all cross-cutting registration (throttles, policies, seam
 * bindings) in one reviewable place, none of it touching orchestrator-owned
 * config or shared routes.
 *
 * Seams to B3 (Access/Badge/WiFi) and B4 (Ops) default to fakes here and are
 * rebound to real implementations at integration (docs/qa/REQUESTS.md). B5's own
 * implementations of the B6 report seams (Inspection/Owner/DocumentIntake) are
 * bound over B6's stubs so the AI producers write into B5 tables.
 */
class B5Bootstrap
{
    public static function boot(): void
    {
        if (app()->bound('casapro.b5.booted')) {
            return;
        }
        app()->instance('casapro.b5.booted', true);

        RateLimiters::register();

        // Ensure the acting token exposes step-up/impersonation helpers B5 relies
        // on (idempotent with B1/B2's registration).
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        self::registerPolicies();
        self::bindProvisioningSeams();
        self::bindReportSeams();
    }

    private static function registerPolicies(): void
    {
        $map = [
            ShortletListing::class => ShortletListingPolicy::class,
            Booking::class => BookingPolicy::class,
            Deposit::class => DepositPolicy::class,
            Inspection::class => InspectionPolicy::class,
            OwnerReport::class => OwnerReportPolicy::class,
        ];

        foreach ($map as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    /** B3/B4 provisioning + B2 levy seams: default fakes, rebound at integration. */
    private static function bindProvisioningSeams(): void
    {
        app()->bindIf(GateCodeMinter::class, FakeGateCodeMinter::class);
        app()->bindIf(StayerBadgeIssuer::class, FakeStayerBadgeIssuer::class);
        app()->bindIf(WifiCardIssuer::class, FakeWifiCardIssuer::class);
        app()->bindIf(TurnoverTickets::class, FakeTurnoverTickets::class);
        app()->bindIf(LevyBilling::class, FakeLevyBilling::class);
        app()->bindIf(UnitTickets::class, FakeUnitTickets::class);
    }

    /** B5 owns the tables behind B6's report seams; bind over B6's stubs. */
    private static function bindReportSeams(): void
    {
        app()->bind(InspectionReports::class, InspectionReportsWriter::class);
        app()->bind(OwnerReports::class, OwnerReportsWriter::class);
        app()->bind(DocumentIntakeConsumer::class, DocumentIntakeDrafter::class);
    }
}
