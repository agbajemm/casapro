# Dependency Requests

Builders: append what you need here (package, why, which module). The orchestrator installs between waves. Never run composer require or npm install yourself.

| Date | Agent | Package | Reason | Status |
|---|---|---|---|---|
| 2026-07-20 | Orchestrator (Addendum B) | kreait/firebase-php | FcmPushDriver via FCM HTTP v1 (B9) | Queued for Phase 2 baseline |
| 2026-07-21 | B7 design-lead | dompurify + @types/dompurify (or isomorphic-dompurify) | Harden the SanitizedHtml render pass. B7 ships a conservative hand-rolled allowlist sanitizer (resources/js/design/lib/sanitize.ts) so the build stays green with zero new deps; swapping in DOMPurify behind the same sanitizeHtml() API is a defense-in-depth upgrade, non-blocking. | Installed 2026-07-21 (dompurify + @types/dompurify); B7/fix-loop may swap sanitize.ts internals behind the same API |
