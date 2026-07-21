<?php

namespace App\Modules\AI\Support;

/**
 * Redacts secrets and full PII before anything is written to ai_messages or the
 * ai_actions audit (SECURITY.md b6 item 10). Access codes, ID/account numbers,
 * passwords and long digit runs are masked. Applied to stored text and to logged
 * tool inputs. This never changes what the model sees at runtime, only what is
 * persisted.
 */
class Redactor
{
    private const SECRET_KEYS = ['code', 'password', 'secret', 'token', 'otp', 'pin', 'document_number', 'account_number', 'wifi_password', 'ssid_password'];

    public function text(string $value): string
    {
        // Mask 4+ digit runs (codes, account/ID numbers), keeping last 2 for context.
        $value = preg_replace_callback('/\b(\d{4,})\b/', function ($m) {
            $digits = $m[1];

            return str_repeat('*', max(0, strlen($digits) - 2)).substr($digits, -2);
        }, $value);

        return (string) $value;
    }

    /** @param array<string,mixed> $input */
    public function input(array $input): array
    {
        $out = [];
        foreach ($input as $key => $value) {
            if (in_array(strtolower((string) $key), self::SECRET_KEYS, true)) {
                $out[$key] = '[redacted]';
            } elseif (is_string($value)) {
                $out[$key] = $this->text($value);
            } elseif (is_array($value)) {
                $out[$key] = $this->input($value);
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }
}
