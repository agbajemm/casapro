# Dependency Requests

Builders: append what you need here (package, why, which module). The orchestrator installs between waves. Never run composer require or npm install yourself.

| Date | Agent | Package | Reason | Status |
|---|---|---|---|---|
| 2026-07-20 | Orchestrator (Addendum B) | kreait/firebase-php | FcmPushDriver via FCM HTTP v1 (B9) | Queued for Phase 2 baseline |
| 2026-07-21 | B1 | (none) TOTP 2FA | RFC 6238 TOTP implemented in-house (`App\Modules\Core\Services\TotpService`, pure PHP HMAC-SHA1 + Base32). No package (pragmarx/google2fa etc.) required. Recorded for visibility. | Not required |
| 2026-07-21 | B1 | (optional) HIBP breach dataset/driver | `BreachChecker` interface with a default `LocalBreachChecker` (common-password list + weakness rules) satisfies SECURITY.md 4.1 with zero config. A future HIBP k-anonymity range driver (behind a flag) would use the built-in HTTP client, no new package. Interface already in place for a drop-in driver. | Not required |
| 2026-07-21 | B7 design-lead | dompurify + @types/dompurify (or isomorphic-dompurify) | Harden the SanitizedHtml render pass. B7 ships a conservative hand-rolled allowlist sanitizer (resources/js/design/lib/sanitize.ts) so the build stays green with zero new deps; swapping in DOMPurify behind the same sanitizeHtml() API is a defense-in-depth upgrade, non-blocking. | Installed 2026-07-21 (dompurify + @types/dompurify); B7/fix-loop may swap sanitize.ts internals behind the same API |
| 2026-07-21 | B2 | (config only, no package) services.paystack.secret_key + services.paystack.base_url in config/services.php | PaystackDriver credentials; behind PAYMENT_DRIVER=paystack flag, FakeDriver default keeps CI keyless | Filed (config, orchestrator-owned) |
| 2026-07-21 | B5 | (none) | Shortlet/Deposits/Tours/Diaspora need no new packages. Money is integer kobo; USD is a display projection computed in-module from a per-report stamped rate. Identity/Payment drivers, upload pipeline, audit writer, automation bus, and AI seams are all consumed from existing interfaces. Recorded for visibility. | Not required |
