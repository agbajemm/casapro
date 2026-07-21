<?php

namespace App\Modules\AI\Database\Seeders;

use App\Models\User;
use App\Modules\AI\Models\AiAction;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Models\AiUsageDaily;
use App\Modules\Billing\Models\DunningMessage;
use App\Modules\Billing\Models\DunningSequence;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * AI module demo dataset (B6). Everything renders correctly with NO api key,
 * showing the designed disabled state: a concierge conversation with a couple of
 * messages and a recorded tool-call audit row, a manager_copilot conversation,
 * ai_usage_daily rows across several days with cache-hit and batch-share figures
 * for the HQ metering demo, and a dunning sequence with drafts awaiting approval.
 *
 * Register in your module (not the orchestrator's DatabaseSeeder): the wiring to
 * call this from the root seeder is filed in docs/qa/REQUESTS.md.
 */
class AiSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return; // base seeder has not run; nothing to hang demo data on
        }

        app(TenantContext::class)->set($estate);

        $resident = User::where('email', 'resident1@harborpoint.test')->first();
        $manager = User::where('email', 'manager@harborpoint.test')->first();

        $this->seedConciergeConversation($estate->id, $resident);
        $this->seedManagerConversation($estate->id, $manager);
        $this->seedUsageMetering($estate->id);
        $this->seedDunning($estate->id, $resident);
    }

    private function seedConciergeConversation(int $estateId, ?User $resident): void
    {
        if (! $resident) {
            return;
        }

        $conversation = AiConversation::firstOrCreate(
            ['estate_id' => $estateId, 'user_id' => $resident->id, 'surface' => 'concierge'],
            ['status' => 'active'],
        );

        if ($conversation->messages()->exists()) {
            return;
        }

        $conversation->messages()->createMany([
            [
                'estate_id' => $estateId,
                'role' => 'user',
                'text' => 'Please create a one-day code for my electrician tomorrow.',
            ],
            [
                'estate_id' => $estateId,
                'role' => 'assistant',
                'text' => 'Done. I minted a single-day access code valid tomorrow 08:00 to 20:00 for your unit.',
                'tools' => [['name' => 'create_access_code', 'status' => 'done']],
                'meta' => ['model' => config('ai.models.core'), 'degraded' => false],
                'input_tokens' => 1420,
                'output_tokens' => 88,
            ],
        ]);

        // Server-side audit row (never client-visible); inputs are redacted at write.
        AiAction::create([
            'estate_id' => $estateId,
            'conversation_id' => $conversation->id,
            'actor_user_id' => $resident->id,
            'tool_name' => 'create_access_code',
            'input' => ['purpose' => 'artisan', 'valid_from' => 'tomorrow 08:00', 'valid_to' => 'tomorrow 20:00'],
            'result_summary' => 'Access code minted for resident unit',
            'status' => 'done',
            'latency_ms' => 210,
            'tokens' => 1508,
        ]);
    }

    private function seedManagerConversation(int $estateId, ?User $manager): void
    {
        if (! $manager) {
            return;
        }

        $conversation = AiConversation::firstOrCreate(
            ['estate_id' => $estateId, 'user_id' => $manager->id, 'surface' => 'manager_copilot'],
            ['status' => 'active'],
        );

        if ($conversation->messages()->exists()) {
            return;
        }

        $conversation->messages()->createMany([
            [
                'estate_id' => $estateId,
                'role' => 'user',
                'text' => 'How do our arrears look this month?',
            ],
            [
                'estate_id' => $estateId,
                'role' => 'assistant',
                'text' => 'Here is the current arrears summary by aging bucket.',
                'tools' => [['name' => 'query_arrears', 'status' => 'done']],
                'meta' => ['model' => config('ai.models.deep'), 'degraded' => false],
                'input_tokens' => 2200,
                'output_tokens' => 140,
            ],
        ]);
    }

    private function seedUsageMetering(int $estateId): void
    {
        $surfaces = [
            ['surface' => 'concierge', 'model' => config('ai.models.core')],
            ['surface' => 'manager_copilot', 'model' => config('ai.models.deep')],
            ['surface' => 'collections', 'model' => config('ai.models.core')],
        ];

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = Carbon::today()->subDays($daysAgo)->toDateString();

            foreach ($surfaces as $i => $s) {
                $input = 40000 + $daysAgo * 1500 + $i * 5000;
                $output = 6000 + $daysAgo * 300 + $i * 800;

                AiUsageDaily::updateOrCreate(
                    ['estate_id' => $estateId, 'usage_date' => $date, 'surface' => $s['surface'], 'model' => $s['model']],
                    [
                        'input_tokens' => $input,
                        'output_tokens' => $output,
                        // Cache hit rate demo: large cache reads relative to writes.
                        'cache_read_tokens' => (int) ($input * 0.7),
                        'cache_write_tokens' => (int) ($input * 0.1),
                        // Batch-share demo: collections is fully batched.
                        'batch_tokens' => $s['surface'] === 'collections' ? ($input + $output) : (int) ($input * 0.2),
                        'request_count' => 12 + $i,
                    ],
                );
            }
        }
    }

    private function seedDunning(int $estateId, ?User $resident): void
    {
        if (! $resident || ! class_exists(Invoice::class)) {
            return;
        }

        $unit = Unit::where('estate_id', $estateId)->first();
        if (! $unit) {
            return;
        }

        DunningSequence::firstOrCreate(
            ['estate_id' => $estateId, 'tone_level' => 1],
            ['name' => 'Gentle nudge', 'days_after_due' => 3, 'auto_send' => true, 'active' => true],
        );
        DunningSequence::firstOrCreate(
            ['estate_id' => $estateId, 'tone_level' => 3],
            ['name' => 'Firm reminder', 'days_after_due' => 30, 'auto_send' => false, 'active' => true],
        );

        $invoice = Invoice::firstOrCreate(
            ['estate_id' => $estateId, 'unit_id' => $unit->id, 'status' => 'overdue'],
            [
                'amount' => 12000000, // NGN 120,000 in kobo
                'balance' => 12000000,
                'issued_at' => Carbon::now()->subDays(40),
                'due_at' => Carbon::now()->subDays(30),
            ],
        );

        // AI-authored drafts awaiting approval (source ai). Level 1 auto-send,
        // level 3 requires manager approval with step-up (B2 owns the send).
        DunningMessage::firstOrCreate(
            ['estate_id' => $estateId, 'invoice_id' => $invoice->id, 'tone_level' => 1],
            [
                'channel' => 'email',
                'subject' => 'A gentle reminder about your service charge',
                'body' => 'Hello, this is a friendly reminder that your service charge is outstanding. A payment link and statement are attached. Thank you.',
                'status' => 'draft',
                'source' => 'ai',
            ],
        );
        DunningMessage::firstOrCreate(
            ['estate_id' => $estateId, 'invoice_id' => $invoice->id, 'tone_level' => 3],
            [
                'channel' => 'email',
                'subject' => 'Outstanding service charge: please act',
                'body' => 'Hello, your service charge remains outstanding. Kindly settle it at your earliest convenience using the attached payment link and statement. Please reach out if you would like to discuss options.',
                'status' => 'draft',
                'source' => 'ai',
            ],
        );
    }
}
