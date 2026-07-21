<?php

namespace App\Modules\AI\Vision;

use App\Models\User;
use App\Modules\AI\Models\AiReviewItem;
use App\Modules\AI\Prompts\AbstractPrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ClaudeClient;
use App\Modules\AI\Services\ImagePipeline;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\ImageRejectedException;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Shared flow for the vision automations (PLAYBOOK 7A): every one is assistive,
 * confidence-scored, human-confirmed for consequential outcomes, fully audited,
 * and routes all images through ImagePipeline (downscale, JPEG, EXIF/GPS strip,
 * optional crop, count_tokens preflight above threshold). With no key the
 * automation returns its designed disabled state; the manual path carries the
 * load. High-confidence non-consequential results may auto-apply; everything else
 * lands in the ai_review_items queue for the owning module to confirm.
 */
abstract class AbstractVisionAutomation
{
    public function __construct(
        protected ImagePipeline $pipeline,
        protected ClaudeClient $client,
        protected PromptAssembler $assembler,
        protected AiGate $gate,
        protected JsonExtractor $json,
    ) {}

    abstract protected function prompt(): AbstractPrompt;

    abstract protected function type(): string;

    /** Whether this confidence is high enough to auto-apply (non-consequential only). */
    protected function canAutoApply(float $confidence): bool
    {
        return false; // consequential by default: always human-confirmed
    }

    /**
     * @param  array{x:int,y:int,width:int,height:int}|null  $crop
     * @return array{available:bool, status:string, confidence?:float, data?:array, review_item_id?:int, message?:string}
     */
    protected function analyze(int $estateId, string $imageBinary, ?User $creator = null, ?array $crop = null, ?string $extra = null): array
    {
        if (! $this->gate->enabled()) {
            return $this->disabled();
        }

        try {
            $image = $this->pipeline->process($imageBinary, $crop);
        } catch (ImageRejectedException $e) {
            return ['available' => true, 'status' => 'rejected', 'message' => $e->getMessage()];
        }

        $content = [$image->toContentBlock()];
        if ($extra) {
            $content[] = ['type' => 'text', 'text' => $extra];
        }

        $request = $this->assembler->assemble($this->prompt(), $estateId, [
            ['role' => 'user', 'content' => $content],
        ]);

        // Count-tokens preflight above the byte threshold (7B.5).
        if ($this->pipeline->needsPreflight($image)) {
            $this->client->countTokens($request->toPayload());
        }

        $parsed = $this->json->object($this->client->message($request)->text());
        $confidence = (float) ($parsed['confidence'] ?? 0.0);

        $autoApply = $this->canAutoApply($confidence);

        $item = AiReviewItem::withoutEstateScope()->create([
            'estate_id' => $estateId,
            'type' => $this->type(),
            'status' => $autoApply ? 'auto_applied' : 'pending',
            'confidence' => $confidence,
            'payload' => $parsed,
            'image_ref' => null, // pipeline output is persisted by the owning module
            'created_by' => $creator?->id,
        ]);

        return [
            'available' => true,
            'status' => $autoApply ? 'auto_applied' : 'review',
            'confidence' => $confidence,
            'data' => $parsed,
            'review_item_id' => (int) $item->id,
        ];
    }

    protected function disabled(): array
    {
        return [
            'available' => false,
            'status' => 'disabled',
            'message' => 'Connect CasaPro Intelligence to enable this vision automation.',
        ];
    }
}
