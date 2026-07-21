<?php

namespace App\Modules\AI\Vision;

use App\Modules\AI\Contracts\InspectionReports;
use App\Modules\AI\Models\AiReviewItem;
use App\Modules\AI\Prompts\Vision\InspectionComparatorPrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ClaudeClient;
use App\Modules\AI\Services\ImagePipeline;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\ImageRejectedException;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Inspection Comparator (PLAYBOOK 7 feature 6, 7A.4). Vision compare of paired
 * move-in/move-out room photos into structured deposit-evidence findings, always
 * labeled "AI-assisted assessment, subject to manager confirmation." Both images
 * pass ImagePipeline; the result is a review item and is stored into B5's
 * inspection_reports via the InspectionReports seam. Disabled state when AI is off.
 */
class InspectionComparator
{
    public function __construct(
        private ImagePipeline $pipeline,
        private ClaudeClient $client,
        private PromptAssembler $assembler,
        private InspectionComparatorPrompt $prompt,
        private InspectionReports $reports,
        private AiGate $gate,
        private JsonExtractor $json,
    ) {}

    /** @return array{available:bool, status:string, confidence?:float, findings?:array, review_item_id?:int, message?:string} */
    public function compareRoom(int $estateId, string $moveInImage, string $moveOutImage, string $room, ?int $inspectionId = null): array
    {
        if (! $this->gate->enabled()) {
            return ['available' => false, 'status' => 'disabled', 'message' => 'Connect CasaPro Intelligence to enable inspection comparison.'];
        }

        try {
            $in = $this->pipeline->process($moveInImage);
            $out = $this->pipeline->process($moveOutImage);
        } catch (ImageRejectedException $e) {
            return ['available' => true, 'status' => 'rejected', 'message' => $e->getMessage()];
        }

        $content = [
            ['type' => 'text', 'text' => 'Room: '.$room.'. First image is move-in, second is move-out.'],
            $in->toContentBlock(),
            $out->toContentBlock(),
        ];

        $request = $this->assembler->assemble($this->prompt, $estateId, [['role' => 'user', 'content' => $content]]);
        $parsed = $this->json->object($this->client->message($request)->text());

        $item = AiReviewItem::withoutEstateScope()->create([
            'estate_id' => $estateId,
            'type' => 'inspection',
            'status' => 'pending', // consequential: manager confirmation required
            'confidence' => (float) ($parsed['confidence'] ?? 0.0),
            'payload' => $parsed,
        ]);

        $this->reports->storeComparison($estateId, [
            'move_in_ref' => null,
            'move_out_ref' => null,
            'findings' => $parsed['findings'] ?? [],
        ]);

        return [
            'available' => true,
            'status' => 'review',
            'confidence' => (float) ($parsed['confidence'] ?? 0.0),
            'findings' => $parsed['findings'] ?? [],
            'review_item_id' => (int) $item->id,
        ];
    }
}
