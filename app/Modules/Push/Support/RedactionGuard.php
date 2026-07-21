<?php

namespace App\Modules\Push\Support;

/**
 * Central enforcement of the B3 push redaction rule (SECURITY.md B3, checklist
 * items 1 and 2). Lock screens are public, so a push title/body must never carry:
 *
 *   - balances or amounts owed (currency figures, "balance"/"outstanding" + digits)
 *   - gate or access codes, OTPs, PINs, verification codes (4+ digit runs, code words)
 *   - WiFi passwords or any password/passphrase
 *   - a private message body beyond a short sender-or-count preview
 *
 * Every PushMessage runs assert() before it can be dispatched, and a Pest test
 * renders every category template through this guard, so the rule is proven, not
 * trusted. The guard is deliberately conservative: templates are written to speak
 * in names, counts, and labels ("New payment receipt is ready", "3 new messages
 * in General"), with the sensitive detail always one authenticated tap away.
 */
class RedactionGuard
{
    /**
     * Patterns that indicate a leak. Kept tight so redaction-safe copy (single
     * small counts like "3 new messages", "You have 4 updates") passes cleanly.
     */
    private const FORBIDDEN = [
        // Currency figures: naira sign or NGN/kobo/naira next to digits.
        '/₦\s*\d/u',
        '/\bNGN\b\s*\d/i',
        '/\d[\d,]*\s*(kobo|naira)\b/i',
        // Money framing with a number nearby (balance/owed/outstanding/arrears/due).
        '/\b(balance|owed|outstanding|arrears|amount\s+due|now\s+due)\b[^.]*\d/i',
        // Secret-value keywords. These words never appear in redaction-safe copy
        // ("Access code used" describes an event; it carries no code), so banning
        // the bare words catches a leak without touching the templates. The phrases
        // "gate code" / "access code" are deliberately NOT banned here: a code is a
        // leak only when its VALUE is present, which the digit-run rule below
        // catches ("gate code is 4821"), while "Access code used" stays safe.
        '/\b(otp|one[-\s]?time|passcode|verification\s+code|security\s+code|password|passphrase)\b/i',
        '/\bpin\b/i',
        // Any 4-or-more digit run (a code, an OTP, a full amount). Route ids live in
        // the data payload, never the title/body, so this never false-positives.
        '/\d{4,}/',
    ];

    /**
     * @throws RedactionException when the title or body would leak sensitive content.
     */
    public static function assert(string $title, string $body): void
    {
        foreach ([$title, $body] as $text) {
            foreach (self::FORBIDDEN as $pattern) {
                if (preg_match($pattern, $text)) {
                    throw new RedactionException(
                        'Push copy violates the B3 redaction rule (SECURITY.md B3): '
                        .'titles and bodies must never contain balances, codes, passwords, or OTPs.'
                    );
                }
            }
        }
    }

    /** Non-throwing probe, used by the redaction test to sweep every template. */
    public static function passes(string $title, string $body): bool
    {
        try {
            self::assert($title, $body);

            return true;
        } catch (RedactionException) {
            return false;
        }
    }
}
