<?php

namespace App\Modules\Community\Support;

/**
 * Conservative server-side sanitizer for Community rich text (marketplace
 * descriptions, announcement/broadcast bodies, handbook pages). SECURITY.md 7.2:
 * sanitize on write (stored clean); the client re-applies the B7 SanitizedHtml
 * allowlist on render (defense in depth). Allows only a small tag set and strips
 * scripts, event handlers, style, and non-http(s) hrefs.
 */
class HtmlSanitizer
{
    private const ALLOWED = '<p><br><b><i><ul><ol><li><a><strong><em><h3><h4>';

    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        // Drop script/style blocks entirely (content included).
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;

        // Keep only the allowlisted tags.
        $html = strip_tags($html, self::ALLOWED);

        // Strip on* event-handler attributes.
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;

        // Strip style attributes.
        $html = preg_replace('/\sstyle\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html) ?? $html;

        // Neutralize non-http(s) hrefs (javascript:, data:, etc.).
        $html = preg_replace_callback('/href\s*=\s*("([^"]*)"|\'([^\']*)\')/i', function ($m) {
            $url = $m[2] ?? $m[3] ?? '';
            if (! preg_match('#^https?://#i', $url)) {
                return 'href="#"';
            }

            return $m[0];
        }, $html) ?? $html;

        return $html;
    }
}
