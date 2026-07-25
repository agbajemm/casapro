<?php

namespace App\Modules\Core\Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Estate;
use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Core\Models\UserTwoFactor;
use App\Modules\Core\Services\AuditWriter;
use App\Modules\Core\Services\PasswordHasher;
use App\Modules\Core\Services\TotpService;
use Illuminate\Database\Seeder;

/**
 * B1 Core demo data (build order B1 Seeds). Additive and idempotent: builds on
 * the Phase 0 harbor-point base. TOTP-enrolls the privileged actors, seeds base
 * notification preferences, and lays down a valid audit chain.
 *
 * Registered via docs/qa/REQUESTS.md for the orchestrator to call from
 * DatabaseSeeder after the Phase 0 base.
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        $totp = app(TotpService::class);
        $hasher = app(PasswordHasher::class);

        // The web console requires verified accounts (auth + verified). Mark the
        // harbor-point login accounts and the HQ admin verified.
        User::whereIn('email', array_merge(
            $estate->members()->pluck('users.email')->all(),
            ['hq@casaproos.test'],
        ))->whereNull('email_verified_at')->update(['email_verified_at' => now()]);

        // Mandatory TOTP for privileged actors (SECURITY.md 4.2).
        foreach (['admin@harborpoint.test', 'manager@harborpoint.test', 'hq@casaproos.test'] as $email) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            UserTwoFactor::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'secret' => $totp->generateSecret(),
                    'confirmed_at' => now(),
                    'recovery_codes' => collect(range(1, 8))->map(fn () => $hasher->make(bin2hex(random_bytes(4))))->all(),
                ],
            );

            NotificationPreference::firstOrCreate(
                ['user_id' => $user->id, 'estate_id' => null],
                NotificationPreference::defaults(),
            );
        }

        // A short, valid audit chain so audit:verify has data to walk.
        $audit = app(AuditWriter::class);
        $admin = User::where('email', 'admin@harborpoint.test')->first();
        if ($admin && AuditLog::where('estate_id', $estate->id)->count() === 0) {
            $audit->write('estate.onboarded', estateId: $estate->id, actorId: $admin->id, actorKind: 'hq_admin', subjectType: 'estate', subjectId: $estate->id, payload: ['plan_id' => $estate->plan_id]);
            $audit->write('estate.feature_toggled', estateId: $estate->id, actorId: $admin->id, actorKind: 'hq_admin', subjectType: 'estate', subjectId: $estate->id, payload: ['flag' => 'wifi', 'value' => true]);
        }
    }
}
