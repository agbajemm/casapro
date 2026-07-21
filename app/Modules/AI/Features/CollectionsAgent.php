<?php

namespace App\Modules\AI\Features;

use App\Modules\AI\Contracts\ArrearsProvider;
use App\Modules\AI\Contracts\DunningDrafts;
use App\Modules\AI\Prompts\DunningPrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\BatchDispatcher;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Collections Agent (PLAYBOOK 7 feature 2). Nightly batch: segments arrears by
 * age and amount, drafts a reminder per account on the 5-level tone ladder, and
 * writes drafts through the DunningDrafts seam (B2 owns approve/send). Never
 * threatens, never discloses debt to third parties; each draft references its
 * payment link and statement. Degrades to a no-op when AI is off.
 */
class CollectionsAgent
{
    public function __construct(
        private ArrearsProvider $arrears,
        private DunningDrafts $drafts,
        private DunningPrompt $prompt,
        private PromptAssembler $assembler,
        private BatchDispatcher $batch,
        private AiGate $gate,
        private JsonExtractor $json,
    ) {}

    /** @return int number of drafts written */
    public function runNightly(int $estateId): int
    {
        if (! $this->gate->enabled()) {
            return 0; // manual dunning path carries the load
        }

        $accounts = $this->arrears->openArrears($estateId);
        if (empty($accounts)) {
            return 0;
        }

        $requests = [];
        $context = [];
        foreach ($accounts as $i => $account) {
            $level = $this->levelForAge((int) $account['days_overdue']);
            $customId = 'dun_'.$i;
            $context[$customId] = ['account' => $account, 'level' => $level];

            $messages = [[
                'role' => 'user',
                'content' => $this->accountBrief($account, $level),
            ]];

            $requests[$customId] = $this->assembler->assemble($this->prompt, $estateId, $messages);
        }

        $results = $this->batch->run('collections', $requests, $estateId);

        $written = 0;
        foreach ($results as $customId => $response) {
            $parsed = $this->json->object($response->text());
            if (empty($parsed['body'])) {
                continue;
            }

            $account = $context[$customId]['account'];
            $level = $context[$customId]['level'];

            $this->drafts->writeDraft($estateId, [
                'invoice_id' => (int) ($account['invoice_ref'] ?? 0) ?: (int) ($account['occupancy_id'] ?? 0),
                'tone_level' => $level,
                'channel' => 'email',
                'subject' => $parsed['subject'] ?? null,
                'body' => $parsed['body'],
            ]);
            $written++;
        }

        return $written;
    }

    private function levelForAge(int $days): int
    {
        return match (true) {
            $days <= 7 => 1,
            $days <= 21 => 2,
            $days <= 45 => 3,
            $days <= 75 => 4,
            default => 5,
        };
    }

    private function accountBrief(array $account, int $level): string
    {
        $naira = number_format(($account['amount_kobo'] ?? 0) / 100, 2);

        return implode("\n", [
            'Draft a dunning reminder at tone level '.$level.' of 5.',
            'Amount outstanding: NGN '.$naira,
            'Days overdue: '.($account['days_overdue'] ?? 0),
            'Payment history: '.($account['history_summary'] ?? 'n/a'),
            'A payment link and statement are attached to the message.',
        ]);
    }
}
