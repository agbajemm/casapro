# CasaPro OS: Decisions Log

Orchestrator-recorded decisions where the PLAYBOOK is silent, or where reality diverges from it. Newest entries at the bottom. Format: date, decision, rationale.

## 2026-07-20: Environment accepted as found (user directive)
- PHP 8.2.12 (XAMPP) accepted instead of the PLAYBOOK 8.3+ requirement. The user directed: use what was found. Framework choice must remain 8.2-compatible.
- MariaDB 10.4.32 (XAMPP) accepted for local dev instead of MySQL 8.0. Consequences builders must honor: no MySQL-8-only SQL (no CHECK-dependent JSON functions beyond MariaDB support, no descending index reliance, no CTE edge features); stick to Laravel schema builder and portable SQL. Production target remains MySQL 8; a compatibility pass is a launch checklist item.
- Flutter SDK pinned to C:\src\flutter (3.44.0, newest of several local installs). Flutter is not on PATH; invoke as C:\src\flutter\bin\flutter.bat. Other installs (C:\flutter 3.41.0, C:\Users\MuhammedAgbaje\flutter 3.41.6, C:\flutter_new) are ignored.
- MariaDB is started manually (mysqld from c:\xampp\mysql\bin, standalone). If the DB is unreachable, start it the same way or via the XAMPP control panel.

## 2026-07-20: AI integration facts verified (PLAYBOOK Sections 7 and 7B, Phase 0 step 6)
Verified against current Anthropic API reference material. Confirmed as written in the PLAYBOOK:
- Endpoint POST https://api.anthropic.com/v1/messages with headers x-api-key, anthropic-version: 2023-06-01, content-type: application/json. SSE streaming via "stream": true (events: message_start, content_block_delta, message_delta, message_stop).
- Prompt caching: cache_control {"type":"ephemeral"} on stable blocks; maximum 4 breakpoints per request; default TTL 5 minutes (write cost 1.25x); 1-hour TTL via {"type":"ephemeral","ttl":"1h"} (write cost 2x, use for low-frequency heavy surfaces per 7B). Usage fields cache_creation_input_tokens and cache_read_input_tokens confirmed for ai_usage_daily metering.
- Message Batches: POST /v1/messages/batches, 50 percent price, up to 100,000 requests or 256MB per batch, poll processing_status until "ended", results stream keyed by custom_id (arrive in any order), results kept 29 days.
- Token counting: POST /v1/messages/count_tokens confirmed for the ImagePipeline preflight.
- Tool use loop: loop while stop_reason == "tool_use", return all tool_result blocks in a single user message. Retry guidance for 429/500/529 confirmed.

Drift recorded (config/ai.php pins reflect these):
- Minimum cacheable prefix is model dependent: about 2048 tokens on Sonnet 4.6, about 4096 on Opus 4.8 and Haiku 4.5. Shorter prefixes silently do not cache. EstateContextBuilder blocks must clear these minimums or caching is a no-op; below-minimum estates simply pay full price (acceptable).
- Model pins: AI_MODEL_FAST=claude-haiku-4-5 (alias preferred over the dated full ID), AI_MODEL_CORE=claude-sonnet-4-6 (as PLAYBOOK specifies; claude-sonnet-5 now exists with intro pricing through 2026-08-31 and is a config-only upgrade later, but it rejects non-default sampling params and uses a new tokenizer, so switching requires an eval pass), AI_MODEL_DEEP=claude-opus-4-8 (current).
- Thinking API on 4.6+ models: use thinking {"type":"adaptive"}; budget_tokens is deprecated/removed on newer tiers. ClaudeClient must not send budget_tokens; effort lives in output_config.effort.
- Vision sizing: 1568px long-edge remains the correct ImagePipeline cap for the fast/core tiers (Sonnet 4.6, Haiku 4.5). Opus 4.7+/Sonnet 5 accept up to 2576px at up to about 3x image-token cost; the pipeline cap stays 1568px for cost discipline per 7B.5.
- Structured outputs: prefer output_config.format (json_schema) over prompt-based "JSON only" where a surface needs guaranteed JSON; the deprecated output_format parameter must not be used.

## 2026-07-20: Agent-type substitution for the live session
The .claude/agents definitions were created mid-session and are not hot-loaded into the running orchestrator session. Per the PLAYBOOK Section 13 substitution rule, subagents in this session run as general-purpose agents with the relevant .claude/agents system prompt embedded verbatim in the task brief and the model overridden to Opus (claude-opus-4-8). Future sessions started from the repo root will register the named agent types directly.

## 2026-07-20: Phase 1 research synthesis, contested calls resolved
Full rationale in docs/research/SYNTHESIS.md Section 1. The five arbitrated calls:
1. Gate Station opaque high-contrast theme is now the DEFAULT at /console/gate, not a toggle. This deviates from PLAYBOOK Section 8 ("high-contrast mode toggle"): sunlight research from all three reports is unanimous that glass fails on cheap tablets outdoors. The toggle now switches back to standard theme for indoor gates.
2. Badge liveness shimmer loop (every 6 to 8s) is permitted alongside the one-shot open sweep, scoped strictly to the badge card and public verify page. R3 established motion as the load-bearing anti-screenshot trust mechanic; R1's performance objection is satisfied by the narrow scope. Never shown on stale offline badges; suppressed under reduced motion.
3. Accent text policy enforced in tokens: gold/jade text only at 20px+ bold or over a 25 percent scrim; coral never as text on glass. Based on R1's measured contrast (3.4:1 worst case), not preference.
4. Blur ceiling stays 24px; a console-density variant (no blur, reduced translucency) is added to the design-system scope for data-dense console surfaces.
5. Quiet-by-default notification philosophy ratified as cross-cutting product policy (M7, M14, push); app-free web-first stayer check-in ratified as the canonical path.

## 2026-07-25: Release-bar closeout and S4 waivers (Phase 5 gate)
Release bar met: 0 S1, 0 S2 open. All S1/S2 fixed and VERIFIED (Q4 pass 2 + orchestrator gate): Q4-SEC-001 (stayer token billing leak), QA-001 (NDPR authorize), QA-002 (token boundary), security headers, ORCH-001 (web session login), WEB-Q2-001 (waitlist render), WEB-Q2-002 (contrast). S3 closed: WEB-Q2-003 (QR alt), Q3-MOB-001 (SOS tests), Q4-SEC-003 (larastan gate now runs via baseline). WEB-Q2-004 WAIVED (mooted by the style-src decision below).
- Larastan gate: retrofit onto an existing codebase via phpstan-baseline.neon at level 5. The gate loads and exits 0; 2233 pre-existing findings are baselined so NEW code is held to level 5. This is "the gate runs" per SECURITY.md 16, not "the codebase is level-5 clean." Baseline burn-down is post-release debt. One baselined finding worth tracking: app/Modules/Shortlet/Seams/Support/ResolvesSeamActor.php instanceof User always-false (seam actor resolution likely always takes the fallback path; audit-attribution nicety, not security-critical, filed as post-release S4).
- S4 waivers (below the S3 release bar, waived for a clean tag): Q3-MOB-002 (ticket headless widget test; device-bound integration test exists), Q3-MOB-003 (on-device integration_test lane needs disk headroom + a booted AVD or a mobile/windows target; headless widget + live-API lanes cover the contract meanwhile).

## 2026-07-22: CSP style-src relaxation (arbitration of SECURITY.md vs framework reality)
SECURITY.md 8A.3 specified style-src with a per-request nonce and no unsafe-inline. In practice React and framer-motion apply layout and animation through inline element styles and dynamically injected <style> elements that cannot carry a per-request nonce (Q2 WEB-Q2-004, Q4 cross-ref). Ratified: style-src is 'self' 'unsafe-inline'; script-src STAYS strict ('self' plus per-request nonce, no unsafe-inline, no unsafe-eval). Rationale: scripts are the XSS execution vector and stay locked; stylesheet injection cannot execute code and its residual risk (exotic CSS-exfil) is acceptable versus breaking the entire animated design system. This is the standard production posture for Inertia + framer-motion apps. The SecurityHeaders middleware carries the note inline.

## 2026-07-21: Addendum C accepted (M15 Deliveries and Parcel Management)
- docs/ADDENDUM_C.md is now part of the playbook. New module M15, new agents B10 (app/Modules/Deliveries/**, resources/js/Pages/Deliveries/**, delivery panel components inside the B3-owned Gate shell) and F6 (mobile/lib/features/resident/deliveries/**), D-Lead micro-order for DeliveryStatusTracker and GateDeliveryCard primitives.
- Smart-locker hardware is DEFERRED behind a stubbed LockerDriver interface with scaffolded UI; estates plug hardware in later without a rebuild.
- Phase-aware integration: arrived during Phase 4 (post contract freeze). docs/api/deliveries.md enters via CHANGELOG amendment; the security-architect runs a scoped C3 review BEFORE B10 builds; B10 runs now (M2 code engine and M3 badge checks are live); F6 runs after B10 endpoints are green AND after F5 merges (delivery push categories must resolve). Golden journey 17 and the Q4 delivery abuse pass extend Section 12.
- Sequencing note: the D-Lead micro-order dispatches first so B10 consumes the two primitives.

## 2026-07-21: sos_alerts table arbitration (B3/B4 collision, reported by B8)
Both Access (B3) and Ops (B4) created sos_alerts. Ruling per the PLAYBOOK Section 5 schema map: the table is canonical in app/Modules/Ops (B4) with the UNION schema (B4's acknowledge/resolve lifecycle plus B3's raise-time kind/lat/lng/note/raised_at; category made nullable). B3's duplicate migration is deleted; B3's raise flow writes raise-time fields through its model pointed at the shared table; B4 owns the lifecycle fields and console. Neither module migrates this table again; changes go through B4 with an orchestrator note.

## 2026-07-20: Phase 2 security review arbitrations
- The 1 S1 + 7 S2 findings in docs/qa/SECURITY_REVIEW_P2.md are all resolved by PRE-FREEZE contract amendment (the freeze had not yet occurred, so the frozen-contract tension the architect flagged does not arise; the amendments are logged in docs/api/CHANGELOG.md and the review file carries RESOLVED-BY-CONTRACT stamps).
- SEC-P2-05 ratified: stayer OTP tokens are Sanctum ability-scoped (stay:{booking}, me:badge, me:wifi) with a server-side EnsureTokenAbilities reject layer. A shortlet guest never reaches host-unit resident data.
- SEC-P2-02 ratified: impersonation tokens carry impersonated_by, every action audits the real actor, and step-up is denied under impersonation.
- CSP frame-src exception approved: tour pages may frame Matterport/Vimeo/YouTube embeds only; any change to that host list requires a new DECISIONS entry. The global CSP stays strict everywhere else.
- SECURITY.md's dual grant scripts (MySQL 8 production, MariaDB 10.4 dev, trigger fallback) accepted as the audit append-only mechanism across both engines.
- Contract-level decisions from the drafting wave ratified: POST /auth/step-up (5-minute window); HQ endpoints under /api/v1/hq/* with estate in path; /me/badge and /me/wifi-cards NO-TENANT (occupancy-scoped); public badge verify at absolute /v/{token}, first-name-only, uniform-time 404; two-stage WiFi QR (password only after audited reveal); structured mentions validated against co-members; anonymous-ballot has-voted split; wallet as a checkout channel; AI degradation always HTTP 200 data.status (never an error envelope); notification-preferences single PUT owned by core.md; owner reports server-scheduled only with immutable FX stamps; push device upsert keyed on install id; urgent-set bypass list server-defined.

## 2026-07-20: Addendum A accepted (M14 Community Messaging)
- docs/ADDENDUM_A.md is now part of the playbook. New module M14, new agents B8 (app/Modules/Messaging/**, resources/js/Pages/Messaging/**) and F4 (mobile messaging screens), D-Lead micro-order for MessageBubble, Composer, ReactionBar, UnreadDivider primitives.
- One-to-one direct messages are explicitly DEFERRED to a future addendum (different privacy and moderation surface). Group channels only in this program.
- Phase-aware integration: the addendum arrived during Phase 0, before the contract freeze. Therefore docs/api/messaging.md is written as part of the Phase 2 contract (with a CHANGELOG entry noting it entered via Addendum A), the security-architect's Phase 2 review includes A5, build order B8 is written alongside B1-B7, B8 joins the Phase 3 wave, F4 joins Phase 4 after F1, and golden journey 15 plus the Q4 messaging abuse pass extend Section 12.
- The ownership matrix is extended: B8 and F4 paths are exclusive as defined in A6.

## 2026-07-20: Addendum B accepted (FCM push rail)
- docs/ADDENDUM_B.md is now part of the playbook. Upgrades the stubbed PushDriver to a real FcmPushDriver behind the same interface. New agents B9 (app/Modules/Push/**, resources/js/Pages/Push/**) and F5 (mobile/lib/core/push/**).
- Phase-aware integration: arrived during Phase 0. docs/api/push.md joins the Phase 2 contract (CHANGELOG entry citing Addendum B), the security-architect Phase 2 review includes B3 and the device-token lifecycle, B9's build order is written alongside the others, B9 joins the Phase 3 wave (paths disjoint from B8), F5 runs after F4's foundation touchpoints in Phase 4. Golden journey 16 and the Q4 push abuse pass extend Section 12.
- Firebase PHP SDK (kreait/firebase-php) is queued in docs/DEPS.md for the Phase 2 dependency baseline. PUSH_DRIVER=fake remains the CI default; FIREBASE_CREDENTIALS and PUSH_DRIVER are documented in .env.example. Human prerequisites (Firebase project, google-services.json, APNs key) are the user's task per B1 and will be listed in README.md.
- Phase 0 note: the PushDriver interface and FakePushDriver already exist as of this entry; the fake will be extended by B9 to record sends for assertions.

## 2026-07-20: Phase 0 scope interpretations
- The Phase 0 boot seed requires estates, users, units, and occupancies to exist before the Phase 3 build wave. Phase 0 therefore ships skeletal core migrations (estates, plans, estate_user, buildings, units, unit_occupancies) owned by the orchestrator; B1 extends them with pure-additive migrations in Phase 3.
- The "stayer booking shell" in the boot seed is represented as a unit_occupancy with role shortlet_guest and a bounded window; the real bookings table arrives with B5 in Phase 3.
- Section 9 defines six agent files; the Phase 0 prompt says "five". Six were created (ui-researcher, module-builder, design-lead, flutter-builder, qa-engineer, security-architect) since all six are referenced by later phases.
- Spatie teams mode makes the team key (estate_id) non-nullable in role assignments, so a truly team-less hq_admin assignment is impossible. Platform (HQ) scope uses sentinel team id 0: hq_admin role and its assignments live under estate_id 0, which can never collide with a real estate (auto-increment ids start at 1). Any HQ authorization check must call setPermissionsTeamId(0) first. Laravel version pinned: 12.64.0. Inertia adapter: inertia-laravel 3.x with @inertiajs/react 3.x (current stable line; the PLAYBOOK's "Inertia v2" refers to the protocol era, superseded).
