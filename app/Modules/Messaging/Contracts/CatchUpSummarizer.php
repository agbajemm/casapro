<?php

namespace App\Modules\Messaging\Contracts;

/**
 * Degradable "catch me up" seam (ADDENDUM_A A2, B6 token economy). B8 owns the
 * interface and a disabled stub; B6 binds the real fast-tier summarizer (lean
 * message DTO, ai_cache keyed on channel + message range). Message content is
 * excluded from AI context except through this explicit flow (A5, checklist 14).
 */
interface CatchUpSummarizer
{
    /**
     * @param  array<int,array{sender:string,body:string,at:string}>  $messages  lean DTO, newest last
     * @return array{status:string, summary?:string, message?:string}
     */
    public function summarize(int $channelId, array $messages): array;
}
