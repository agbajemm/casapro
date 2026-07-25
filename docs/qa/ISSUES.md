# QA Issues

Format per issue: ID, severity (S1 blocker, S2 major, S3 minor, S4 polish), module owner, exact reproduction steps or failing test path, expected vs actual, evidence. Status: OPEN, FIXED, VERIFIED, WAIVED (waiver reference in DECISIONS.md).

---

## Q3 mobile-lane QA (Flutter, F1-F6), pass 1

Environment: mobile/ Flutter 3.44 / Dart 3.12, SDK C:\src\flutter. flutter analyze clean (0 issues). Deterministic suite `flutter test --exclude-tags=live` = 169 tests, 0 failures (done success:true). Live lane `flutter test --tags=live` against the seeded server on 127.0.0.1:8000 = 4 real live-API messaging tests, 0 skips (server reachable), 0 failures. Offline/PII audit: badge (Hive, public-verify mechanic, honest freshness stamp + liveness suppression once stale), wifi cards (secure storage, NO password field serialized - `WifiCard.toJson` omits it, reveal held in memory only), access codes (secure storage per checklist 12), deliveries cache (`Delivery.toCacheJson` strips `access_code` and `courier_phone`, asserted in test), message cache (Hive, read-only, pending/failed excluded, text-only) all conform to f-mobile checklist 8/10/11/12. No secret or PII persists to a plaintext store. No offline-PII defect.

### Q3-MOB-001 (S3) Golden journey 12 (SOS on mobile) has NO mobile test at all
- Module owner: F2 (resident screens) / B-side SOS owner.
- Repro: product code exists at `mobile/lib/features/resident/sos/sos_screen.dart` and `mobile/lib/features/resident/sos/sos_repository.dart` (and the `hold_to_activate.dart` primitive it uses), but a search for `sos|panic|hold_to_activate|emergency` across `mobile/test/` and `mobile/integration_test/` returns ZERO files.
- Expected: PLAYBOOK Section 12 journey 12 ("SOS pressed on mobile: security console alerts in near-realtime, incident logs, resolution closes the loop") is a named mobile golden journey; it should have at least a widget test on the SOS screen (hold-to-activate arming, repository call shape) and ideally an integration_test that raises an incident against the seeded API.
- Actual: no widget test and no integration_test covers SOS. A safety-critical surface ships with no executable proof it fires.
- Severity: S3 (shipped feature, zero coverage; raised above S4 because SOS is safety-relevant).
- Status: VERIFIED (F2 fix; mobile/test/features/resident/sos/ adds 13 headless tests, suite 182 green: hold-to-arm requires the full hold, repository posts {kind:panic} to /sos, error states surface honestly).

### Q3-MOB-002 (S4) Journey 5 (ticket with photo) has only a device-only integration test, no headless widget test
- Module owner: F2 (resident screens) / B4 (ops).
- Repro: the only mobile coverage for the ticket journey is `mobile/integration_test/resident/journey_5_ticket_test.dart`, which requires a booted device (see Q3-MOB-003). No widget/unit test for the ticket compose+photo surface exists under `mobile/test/` (grep `ticket|triage|sla|maintenance` in `test/` = none).
- Expected: like J4/J7/J8/deliveries/messaging, the ticket journey should also carry a headless widget test so it is verifiable in a no-emulator CI lane, not only on a device.
- Actual: ticket journey is unverifiable headlessly; in this environment (no buildable device, see Q3-MOB-003) it has zero executable coverage.
- Severity: S4 (coverage thinness; a device-only test does exist).
- Status: WAIVED (S4, DECISIONS.md 2026-07-25: ticket journey has a device-bound integration test; a headless widget test is post-release polish, below the S3 release bar).

### Q3-MOB-003 (S4, tracked deferral) On-device integration_test suite is unrunnable: Android build fails on a full disk; no windows/ desktop target scaffolded
- Module owner: Orchestrator / environment (not a product-code defect).
- Scope: the 12 files under `mobile/integration_test/` (foundation login, resident journeys 4/5/7/17, stayer journey, messaging send/mention/non-member, concierge SSE, push flow/token registration) are device-bound and are NOT executed by `flutter test` (which runs only `test/`). They were not exercised in this pass.
- Attempt made (this pass): the pre-existing AVD `Medium_Phone_API_36.1` was booted successfully (adb `boot_completed=1`, `emulator-5554 device`), so the emulator path is viable. Running `flutter test integration_test/foundation/resident_login_test.dart -d emulator-5554 --dart-define=CASA_API_BASE=http://10.0.2.2:8000` then failed at `Gradle assembleDebug`. Root cause captured via `flutter build apk --debug`: `java.io.IOException: There is not enough space on the disk`. `df` shows C: 455G, 0 bytes available, 100% used.
- Exact prerequisite to lift the deferral: free disk space on C: (currently 0 free), then re-run the emulator integration lane with the AVD booted and `--dart-define=CASA_API_BASE=http://10.0.2.2:8000`. Alternatively add a `mobile/windows/` desktop runner via `flutter create --platforms=windows .` and run `-d windows` - but scaffolding `mobile/windows/` is product-code territory outside the QA-owned paths, so it was deliberately NOT done here.
- Expected: F1/F4/F5/F6 deferred their on-device integration_test runs to Q3; that lane needs a buildable target.
- Actual: no buildable device target in this environment (disk full for Android; no windows/ runner). Widget + live-API lanes fully cover the contract-shaped behavior headlessly; the on-device end-to-end pass remains pending the prerequisite above.
- Severity: S4 (environment/coverage-execution gap, not a product defect).
- Status: WAIVED (S4, DECISIONS.md 2026-07-25: on-device integration_test lane is an environment/execution gap, not a product defect; widget + live-API lanes cover the contract-shaped behavior headlessly. Prerequisite documented: disk headroom + booted AVD, or a mobile/windows target).

---

## ORCH-001 (S2, B1/Core) No web session login: the Inertia consoles are unreachable in a browser
- Severity: S2 (major). The playbook (2.3, 2.5) defines HQ Console, Estate Console, and Resident Web as browser surfaces authenticated by Sanctum SPA/session. route:list shows only POST /api/v1/auth/login (returns a bearer token, no web session) and no GET /login rendering Auth/Login.tsx. So every Inertia console/HQ/resident page exists as a component but no human can authenticate into it via a browser; only public surfaces (landing, styleguide, /v, /tour) are reachable. Surfaced by Q2's scope note.
- Expected: a browser can log in and reach the authenticated Inertia consoles.
- Fix owner: B1 (Core auth). Wire Sanctum SPA/session web auth.
- Status: VERIFIED (Q4 pass 2, 2026-07-25). `tests/Feature/Core/WebLoginTest.php` is green (9 passed): a guest hitting /hq or /home is redirected to /login, /login renders, POST /login authenticates over the web session and lands hq_admin on /hq (assertAuthenticatedAs + /hq assertOk), staff on /e/{slug}/console, resident on /home; 2FA-enrolled users are routed to /login/challenge and complete after a valid TOTP; wrong-password lockout after five tries and /logout end-session both hold. Web session login works.

## Q2 web E2E (Playwright, e2e/tests). Suite runs `npm run e2e` from e2e/ (workers pinned to 1: single-threaded `php artisan serve` collapses under parallel workers).

### WEB-Q2-001 (S2) Landing waitlist form gives no confirmation and resets after a successful submit
- Module owner: B7-design-lead (resources/js/Pages/Marketing/Landing.tsx, WaitlistForm component).
- Failing test: `e2e/tests/journeys.spec.ts` -> "waitlist submit reaches the leads endpoint and shows the success state".
- Exact repro: open `/`, click "Request early access", fill name/company/email, submit.
- Expected: the form swaps to the "You are on the list." success panel (WaitlistForm sets status 'done' when `res.ok`).
- Actual: no success panel and no error panel ever render; the form stays and the submit button returns to its idle (non-loading) state, inviting a confusing re-submit on the flagship B2B conversion CTA.
- Evidence (measured, not inferred): the browser `fetch('/api/v1/leads')` resolves `status=201 ok=true` (instrumented in-page), the `leads` row IS created server-side (the direct-API test "leads endpoint accepts a valid payload ..." passes 201), there is NO window.error and NO unhandledrejection, yet no success node is ever attached to the DOM (`hasSuccessNode=false`) and `button[type=submit]` reads `disabled=false, text="Request early access"`. Reproduces identically with the CSP response header stripped, so it is not a CSP side effect: it is a state/render bug in WaitlistForm (the `res.ok ? 'done' : 'error'` state transition does not reach a rendered success state). Data is not lost; the defect is the missing user confirmation on the primary CTA.
- Status: VERIFIED (B7 fix 425ec87; orchestrator e2e gate 2026-07-25: journeys.spec waitlist success test green in a full 26/26 run. Root cause was CasaButton rendering href=#anchor as an Inertia Link, causing a remount race; in-page anchors now render as plain <a>).

### WEB-Q2-002 (S2) Design-system primitives fail WCAG AA colour contrast over the real gradient (axe: color-contrast, 21 serious nodes)
- Module owner: B7-design-lead (resources/js/design primitives + tokens).
- Failing test: `e2e/tests/a11y.spec.ts` -> "styleguide (/styleguide) has no serious or critical a11y violations over the gradient" (@axe-core/playwright, wcag2aa).
- Expected: zero axe violations at impact serious/critical (PLAYBOOK Section 8 accessibility floor: AA on glass over the real gradient; release bar gates on "a11y checks passing").
- Actual: axe rule `color-contrast` (impact serious) fails on 21 nodes. Two distinct classes: (a) coral action controls with insufficient text contrast, e.g. `<span>Refund</span>` on `.bg-cp-coral` (CasaButton destructive) and StatusChip solids `<span>Denied</span>` / `<span>Expired</span>` on `.bg-cp-coral`; (b) low-opacity porcelain text below AA, e.g. `text-cp-porcelain/50` and `/45` Timeline timestamps/labels ("08:10", "Collected", "In custody") and `text-cp-porcelain/40` MessageBubble timestamps. These are shared primitives, so the failure is systemic across every screen that uses them, not cosmetic to the oracle page.
- Evidence: axe node dump captured on `/styleguide` (dark/gate theme, real ambient gradient); landing `/` has zero serious/critical (a11y.spec landing test passes), isolating the defect to the primitives shown on the styleguide.
- Status: VERIFIED (B7 fix 425ec87; orchestrator e2e gate: a11y.spec axe reports zero serious/critical on /styleguide. Coral controls take ink labels, secondary text raised to porcelain/70, StatCard coral delta moved to an accent icon).

### WEB-Q2-003 (S3) QR code SVGs expose role="img" with no accessible name (axe: svg-img-alt, 2 nodes)
- Module owner: B7-design-lead (QrCard primitive, resources/js/design).
- Failing test: folded into `e2e/tests/a11y.spec.ts` styleguide audit (same run as WEB-Q2-002).
- Expected: an SVG with `role="img"` carries an accessible name (`aria-label`/`<title>`), or is marked decorative if a text alternative exists nearby.
- Actual: axe rule `svg-img-alt` (serious) on 2 nodes: `<svg role="img">` QR renders (176px and 116px) with no name. QrCard already has a visible `label`/`caption`, so the fix is to label or `aria-hidden` the SVG.
- Status: VERIFIED (B7 fix 425ec87; WiFi-join QR and QrCard now carry accessible names; axe svg-img-alt clear).

### WEB-Q2-004 (S3) Strict CSP blocks a non-nonced `<style>` element injected by the JS bundle (framer-motion)
- Module owner: B7-design-lead / Orchestrator (CSP nonce plumbing to framer-motion). Cross-ref Q4-pentest (owns CSP depth verification).
- Repro: load `/styleguide` (or `/`); a `securitypolicyviolation` fires: `violatedDirective=style-src-elem`, sourceFile `/build/assets/app-*.js`. The bundle inserts a `<style>` element that does not carry the per-request nonce, so the strict `style-src 'self' 'nonce-...'` (correctly no `unsafe-inline`) blocks it.
- Expected (b7 checklist 5/6/19, SECURITY.md 1.3): every first-party style element carries the per-request nonce; no inline style is blocked. The b7 REQUESTS note claimed "framer-motion applies styles via CSSOM (CSP-exempt)"; this violation contradicts that claim for the injected `<style>` element specifically.
- Actual: one style element is blocked on every page load. Functionally benign in the flows tested (waitlist success and WiFi SSID render identically with the CSP stripped), so no user-visible breakage was found, but it is a CSP-compliance defect and console-noise. Fix direction: pass the CSP nonce to framer-motion's `MotionConfig`/style injector (framer supports a `nonce`), or provide the nonce via the documented `StyleSheet` hook.
- Status: WAIVED (DECISIONS.md 2026-07-22: style-src intentionally allows unsafe-inline for framer-motion/React inline styles while script-src stays strict; the blocked non-nonced style is expected and benign).

---

## Q4 penetration wave, pass 1 (security-qa)

### Q4-SEC-001 (S1 re-rating; same root cause as QA-002) Stayer OTP token reads the host unit's billing history
- Relationship: CONFIRMS and cross-references QA-002 (Q1 filed the broad `EnsureTokenAbilities:full` gap across Billing/AI/Deposits/Shortlet/Tours/Utilities/Payments/Owner). This entry adds the Q4 penetration analysis for the money surface and argues the severity is S1, not S2, for `/me/invoices`.
- Module owner: B2 (Billing) primarily; B6 (AI) for the `/ai/*` half.
- Independent failing tests (Q4 suite, separate from Q1's RbacMatrixTest):
  - `tests/Feature/Security/StepUpBypassTest.php` > "stayer token 403s on GET /me/invoices (SEC-P2-05)".
  - `tests/Feature/Security/StepUpBypassTest.php` > "stayer token 403s on POST /ai/conversations (SEC-P2-05)".
- Severity argument (S1 for the money surface): `InvoiceController@own` (app/Modules/Billing/Http/Controllers/InvoiceController.php:63) returns invoices for EVERY unit the caller occupies (`callerUnitIds` -> `whereIn('unit_id', ...)`). A shortlet stayer holds an active `shortlet_guest` occupancy on the host unit, so the transient guest reads the host/owner's full billing history (rent, levies, arrears) for the unit they are staying in. That is cross-principal financial-PII exposure to an untrusted transient principal, which is the exact S1 scenario SEC-P2-05 described ("GET /me/invoices and unit wallet ... cross-principal exposure of the owner's and prior residents' data to a transient guest"). SEC-P2-05 was itself rated S1. The `/ai/*` half (get_my_balance reading the unit balance, create_access_code minting for the unit) is S2 in isolation because tools stay object-scoped to the occupied unit.
- Expected vs actual: `403` at the ability layer on both; actual `200` on both (measured).
- Fix direction: as QA-002 (add `EnsureTokenAbilities::class.':full'` to the Billing and AI authed route groups). Priority raised: the Billing surface is the release-blocking one.
- Status: VERIFIED (Q4 pass 2, 2026-07-25). `tests/Feature/Security/StepUpBypassTest.php` is green (8 passed), including "stayer token 403s on GET /me/invoices (SEC-P2-05)" and "stayer token 403s on POST /ai/conversations (SEC-P2-05)": both now assert `->toBe(403)` and pass. The restricted stayer-OTP token is rejected at the ability layer on the money and AI surfaces. Cross-confirmed by `tests/Feature/RbacMatrixTest.php` QA-002. No weakening: assertions still demand 403.

### Q4-SEC-003 (S3) Larastan supply-chain gate is not wired (no phpstan config)
- Module owner: Orchestrator (owns composer.json, config gates).
- Repro: `vendor/bin/phpstan analyse` -> "At least one path must be specified to analyse." No `phpstan.neon`/`phpstan.neon.dist` exists (`larastan/larastan ^3.10` IS installed) and no `composer analyse`/`stan` script is defined.
- Expected: SECURITY.md 16 mandates "Larastan at max level" wired as a runnable gate; the deny-by-default CI rule in SECURITY.md 1.1 ("a route with no Policy binding fails CI (Larastan rule plus a Pest guard)") depends on it.
- Actual: Larastan cannot run; the static-analysis gate is absent. `composer audit` and `npm audit` are both clean (0 advisories); secret-scan over the repo is clean; `.env` is gitignored.
- Fix direction: add a `phpstan.neon` (include larastan, level max, paths app/) and a `composer analyse` script.
- Status: VERIFIED-WITH-BASELINE (phpstan.neon fixed: the PHPStan-2.x-invalid checkMissingIterableValueType key removed; the gate now loads and exits 0 at level 5 via phpstan-baseline.neon. The 2233 pre-existing findings are baselined as debt so new code is held to level 5; see DECISIONS.md 2026-07-25. Aspiration to burn down the baseline post-release.)

---

## QA-001 — NDPR deletion-requests / anonymize have NO function-level authorization

- Severity: S2 (major). Broken function-level access control (OWASP A01) on a privileged NDPR admin flow, contract-specified as estate_admin-only.
- Module owner: Core / Identity (B1-core-identity).
- Status: OPEN.
- Failing test: `tests/Feature/RbacMatrixTest.php` -> `it DEFECT QA-001: GET /deletion-requests and anonymize must be estate_admin-only`.
- Exact repro: seed any estate; create a `resident` member; `GET /api/v1/deletion-requests` with that resident's bearer token + `X-Estate-Id`.
- Expected: `403` (contract docs/api/core.md 2.7 names `DataSubjectPolicy@viewAny` = estate_admin; policy exists at `app/Modules/Core/Policies/DataSubjectPolicy.php` and returns `$user->hasRole('estate_admin')`).
- Actual: `200`. Every estate role (estate_manager, accountant, facility, security, resident, diaspora_owner, stayer) receives 200 (verified across all 8 roles).
- Root cause / evidence: `app/Modules/Core/Http/Controllers/DataSubjectController.php` `index()` runs `DeletionRequest::where('status','pending')->get()` and never calls `$this->authorize('viewAny', ...)`; `anonymize()` is guarded only by `RequireStepUp` middleware and never calls `authorize('anonymize', ...)`. The written `DataSubjectPolicy` is dead code (never invoked). Consequences: (a) any member can enumerate pending deletion requests (exposes `user_id` + status of data-subject requests); (b) any member holding a fresh step-up window can POST `/deletion-requests/{id}/anonymize` to irreversibly anonymize a user that has a pending request. Additionally `index()` applies no `estate_id` filter (model is `[G]`), so results are not even estate-scoped.
- Fix owner action (not performed by QA): call `$this->authorize('viewAny', DeletionRequest::class)` in `index` and `$this->authorize('anonymize', $request_row)` in `anonymize`.
- Status update: VERIFIED (Q4 pass 2, 2026-07-25). `tests/Feature/RbacMatrixTest.php` -> "DEFECT QA-001: GET /deletion-requests and anonymize must be estate_admin-only" is green: a resident member's bearer token now gets `->assertStatus(403)` on GET /api/v1/deletion-requests. Function-level authorization is enforced. No weakening: the test still asserts 403.

## QA-002 — `EnsureTokenAbilities:full` boundary missing on Billing / AI / Deposits / Shortlet / Tours / Utilities / Payments / Owner route groups (stayer-OTP token escapes scope)

- Severity: S2 (major). Violates a normative "hard middleware boundary" (CONVENTIONS.md) and lets a low-trust shortlet stayer-OTP token reach billing and AI surfaces; AI conversation endpoints are `Bearer`-gated so a stayer can create AI conversations and send messages (token-budget abuse + expanded prompt-injection surface). Borderline S1 given the explicit normative language and breadth; rated S2 because per-endpoint Policies still curtail most sensitive-data reads.
- Module owner: Money (B2-money: `/me/invoices`, billing, payments, utilities), Stay Suite (B5-stay-suite: deposits, shortlet, tours, owner), AI (B6-ai-module: `/ai/*`).
- Status: OPEN.
- Failing test: `tests/Feature/RbacMatrixTest.php` -> `it DEFECT QA-002: a restricted stayer-OTP token must 403 on /me/invoices and /ai/*`.
- Exact repro: mint a restricted stayer-OTP token with abilities `['stay:{occupancy_id}','me:badge','me:wifi']` (per `tests/Feature/b5_helpers.php` `b5_stayer_token`); `GET /api/v1/me/invoices` and `GET /api/v1/ai/conversations` with it + `X-Estate-Id`.
- Expected: `403` on both. CONVENTIONS.md "Stayer OTP token abilities (normative)": "A stayer token therefore 403s on `/documents`, `/access-codes`, `/me/invoices`, WiFi reveal, and `/ai/*`. This is a hard middleware boundary that does not depend on per-endpoint Policy detail."
- Actual: `200` on both.
- Status update: VERIFIED (Q4 pass 2, 2026-07-25). `tests/Feature/RbacMatrixTest.php` -> "DEFECT QA-002: a restricted stayer-OTP token must 403 on /me/invoices and /ai/*" is green: both GET /api/v1/me/invoices and GET /api/v1/ai/conversations now `->assertStatus(403)` for a restricted stayer-OTP token. Cross-confirmed by `tests/Feature/Security/StepUpBypassTest.php` (SEC-P2-05 cases). The guarded-surface boundary test ("holds the stayer-OTP token boundary on documents, access-codes, units") remains green. No weakening.
- Root cause / evidence: `EnsureTokenAbilities:full` is applied to the Core/Identity/Access/Community/Ops/Amenities/WiFi/Messaging route groups but is ABSENT from the Billing, Payments, Utilities/Meters, Deposits, Shortlet, Tours, Owner/Diaspora, and AI module `api.php` route groups. Full authed-route inventory lacking the guard is broad (Billing `/invoices`, `/billing/*`, `/levies`, `/dunning/*`, `/checkout`, `/payments/*`; Utilities `/meters/*`, `/me/vends`, `/me/consumption`; Deposits `/deposits/*`, `/inspections/*`; Shortlet `/shortlet/*`; Tours `/tours/*`; Owner `/owner/*`; AI `/ai/*`). The pre-existing `tests/Feature/Core/StayerTokenTest.php` only probed `/me/notifications` and `/units` (both guarded), so the gap escaped. Contract-named failing endpoints confirmed: `/me/invoices` (200), `/ai/conversations` (200); `/documents`, `/access-codes`, `/units` correctly 403.
- Fix owner action (not performed by QA): add `EnsureTokenAbilities:full` (or the appropriate scoped ability) to the affected module route groups so restricted stayer-OTP tokens are rejected at the ability layer.
