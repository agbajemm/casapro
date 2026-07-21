<?php

namespace App\Modules\Community\Services;

use App\Modules\AI\Contracts\Announcements;
use App\Modules\Community\Models\Announcement;
use App\Support\Tenancy\TenantContext;

/**
 * Binds the real Community announcements feed over B6's Announcements stub (the AI
 * seam that surfaces recent estate announcements). Returns a lean DTO only; no rich
 * body, no PII (SECURITY.md 8A.9 lean-DTO rule). Reads without the tenant global
 * scope and filters explicitly by estate so the seam works from a background/AI
 * context that has not bound TenantContext.
 */
class AnnouncementsAdapter implements Announcements
{
    public function __construct(private TenantContext $tenant) {}

    /**
     * @return array<int, array{title:string, published_at:string, summary:string}>
     */
    public function recentForEstate(int $estateId, int $limit = 5): array
    {
        return Announcement::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(max(1, min(50, $limit)))
            ->get()
            ->map(fn (Announcement $a) => [
                'title' => (string) $a->title,
                'published_at' => $a->published_at?->toIso8601String() ?? '',
                'summary' => $this->summarize($a->body),
            ])
            ->all();
    }

    /** Strip tags and clamp to a short plain-text summary. */
    private function summarize(?string $body): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $body)) ?? '');

        return mb_strlen($text) > 160 ? mb_substr($text, 0, 157).'...' : $text;
    }
}
