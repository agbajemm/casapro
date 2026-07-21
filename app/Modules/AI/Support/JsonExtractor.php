<?php

namespace App\Modules\AI\Support;

/**
 * Pulls the JSON object out of a JSON-mode model reply. Model output is untrusted
 * data: this parses, never evaluates. Returns [] when no valid object is found so
 * callers degrade rather than throw.
 */
class JsonExtractor
{
    public function object(string $text): array
    {
        $text = trim($text);

        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fall back to the first balanced {...} span.
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }
}
