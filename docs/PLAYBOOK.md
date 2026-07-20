# CasaPro OS, Full Build Playbook (Claude Code Multi-Agent Edition)

Save this file at `docs/PLAYBOOK.md` in your repo before starting. Every agent will be pointed at it. It is the single source of truth. When an agent's judgment conflicts with this document, this document wins. When this document is silent, the orchestrator decides and records the decision in `docs/DECISIONS.md`.

How to use this document:
1. Read Section 13 (Environment Setup) and complete it manually.
2. Create the repo, save this file at `docs/PLAYBOOK.md`.
3. Create the agent definition files from Section 9 and `CLAUDE.md` from Section 10.
4. Launch Claude Code as the Fable orchestrator and paste the Phase 0 prompt from Section 11.
5. Feed each subsequent phase prompt when the orchestrator reports the prior phase gate is passed.

---

## 1. Product Identity (locked)

**Name:** CasaPro OS. Casa, the home; Pro, professionally run; OS, the operating system that runs it. The name is the promise: every estate on the platform is run like a world-class operation. Domain: casaproos.com. Short form in UI: CasaPro. Mobile package: com.casaproos. AI layer: CasaPro Intelligence.

**Positioning:** The automation-first, AI-operated estate OS for Nigeria's premium residential market: gated communities, serviced estates, and luxury high-rise towers (Eko Atlantic / Banana Island / Ikoyi class), with a diaspora owner product on top. Design center of gravity: the system does the work (billing, provisioning, revocation, reconciliation, reminders, reports) and humans approve the sensitive moments.

**Tagline candidates:** "Your estate, expertly run." / "The operating system for premium estates." / "Run the estate like a pro."

**Brand palette ("Casa Verde and First Light"):** the enduring green of premium grounds, the warm gold of a lit home at dusk.

| Token | Hex | Use |
|---|---|---|
| `--cp-abyss` | `#071E17` | Deepest dark layer, app background base |
| `--cp-canopy` | `#0A2E23` | Primary brand, dark surfaces, gradients |
| `--cp-canopy-2` | `#12463A` | Gradient partner, hover states on dark |
| `--cp-gold` | `#C9A961` | First Light. Primary CTA, badge seals, luxury accents |
| `--cp-gold-soft` | `#E3CFA2` | Gold text on dark, subtle highlights |
| `--cp-jade` | `#2FBF8F` | New Leaf. Success, live indicators, interactive glow |
| `--cp-porcelain` | `#F6F3EC` | Light surfaces, text on dark |
| `--cp-ink` | `#10161A` | Text on light |
| `--cp-amber` | `#E0A458` | Warnings, pending states |
| `--cp-coral` | `#D96C5F` | Errors, overdue, destructive |
| `--cp-mist` | `rgba(255,255,255,0.10)` | Glass fill on dark |
| `--cp-hairline` | `rgba(255,255,255,0.15)` | Glass borders |

**Glass recipe (dark, default):** panel = `--cp-mist` fill, `backdrop-filter: blur(24px) saturate(140%)`, 1px border `--cp-hairline`, radius 20 to 24px, soft shadow `0 8px 40px rgba(0,0,0,0.35)`. Layer over an ambient emerald gradient (`--cp-abyss` to `--cp-canopy-2`) with one or two large, slow-drifting jade/gold radial glows at low opacity. On light mode: panels are `rgba(255,255,255,0.55)` over Porcelain with ink text.

**Typography seed (research agents may refine, orchestrator ratifies):**
- Display: Fraunces (variable) or Gambetta. Characterful serif used with restraint: numbers, headlines, badge names.
- Body/UI: Switzer or General Sans (Fontshare, free commercial). Clean grotesk, high legibility on glass.
- Data/mono: Spline Sans Mono or JetBrains Mono for codes, amounts, meter readings.
- Flutter: bundle the same families as assets for pixel parity.

**Copy voice:** confident, warm, precise. Sentence case. Active verbs ("Generate code", not "Submit"). Never use em dashes anywhere: not in UI copy, not in docs, not in commit messages, not in generated notifications. Use commas, colons, or parentheses instead. Currency is NGN with the naira symbol and thousands separators; USD appears only in the diaspora module.

---

## 2. Locked Architecture Decisions

These are decided. Agents do not relitigate them.

1. **Backend:** PHP 8.3+, Laravel 11 (or latest stable 12 if released to composer as stable; orchestrator pins the version in Phase 0 and records it). MySQL 8.0. Redis optional; default queue driver is `database` so the stack runs anywhere, with a config flag to switch to Redis + Horizon later.
2. **Multitenancy:** single database, shared schema, `estate_id` scoping (Section 4). No database-per-tenant, no schema-per-tenant.
3. **Web frontend:** React 18 + TypeScript via **Inertia.js v2** inside the Laravel app, bundled with Vite. Three web surfaces, one codebase:
   - **HQ Console** (`/hq`): platform superadmin (you): onboard estates, plans, feature flags, AI usage metering, global metrics.
   - **Estate Console** (`/console`): estate admins, managers, accountants, facility staff, and the **Gate Station** (a big-button, tablet-friendly security screen at `/console/gate`).
   - **Resident Web** (`/home`): residents, diaspora owners, and shortlet stayers on the web.
   - **Marketing site** (`/`): the public landing page, same app, marketing route group.
4. **Mobile:** Flutter (single codebase, iOS + Android) for **residents and stayers only**. Staff and admins have no mobile app. Flutter consumes the same versioned REST API.
5. **API:** `routes/api.php`, prefix `/api/v1`, Laravel Sanctum personal access tokens for mobile, Sanctum SPA/session for web. Everything the Flutter app needs exists as an API endpoint first; Inertia pages may use web controllers but must call the same service layer.
6. **Realtime:** Laravel Reverb (websockets) behind a feature flag `realtime.enabled`. In-app notifications work via polling fallback (30s) when disabled so local dev never blocks on it.
7. **RBAC:** `spatie/laravel-permission` in **teams mode** with `team_id = estate_id`. Roles per estate: `estate_admin`, `estate_manager`, `accountant`, `facility`, `security`, `resident`, `diaspora_owner`, `stayer`. Platform role `hq_admin` lives outside team scope.
8. **Payments:** Paystack module (dedicated virtual accounts per unit, transaction init, webhooks, transfer/refund for deposit returns) behind a `PaymentDriver` interface with a `FakeDriver` for local dev and tests. Mono/other providers can be added later without touching callers.
9. **AI:** Claude API (Anthropic Messages API) is a first-class module built in Phase 3, not an afterthought. Full spec in Section 7. The system boots and runs with no API key; AI features show a "Connect CasaPro Intelligence" state until `ANTHROPIC_API_KEY` is set.
10. **Files/media:** Laravel filesystem, `local`/`public` disks in dev, S3-compatible flag for production. Images processed with `intervention/image` (thumbnails for inspection photos, badge photos).
11. **Mail:** queued mailables; `log` driver in dev (or Mailpit if installed). Every notification is written to the `notifications` table (in-app) AND queued to email. WhatsApp/SMS are interface-stubbed (`ChannelDriver`) for later.
12. **Testing:** Pest (backend), Playwright (web E2E, lives in `/e2e`), `integration_test` + widget tests (Flutter). CI-style scripts in `composer.json` and `package.json` so QA agents run one command per suite.
13. **Repo layout:** monorepo.

```
casapro-os/
  app/                 Laravel app (modules under app/Modules/*)
  resources/js/        React (Inertia) app
  resources/js/design/ Design system package (tokens, primitives)
  routes/
  database/
  docs/                PLAYBOOK.md, DECISIONS.md, STATE.md, api/, research/, qa/
  e2e/                 Playwright
  mobile/              Flutter app (casapro_app)
  .claude/agents/      Subagent definitions
  CLAUDE.md
```

14. **Module convention:** each backend domain lives in `app/Modules/{Name}` with `Models/`, `Services/`, `Http/Controllers/`, `Http/Requests/`, `Policies/`, `routes.php`, `api.php`. A single orchestrator-owned loader (`app/Providers/ModuleServiceProvider.php`) auto-registers every module's routes and policies. Builders never edit shared route files; they only add files inside their module. This is what makes 7 parallel builders possible.

---

## 3. Feature Scope, by Module

Modules M0 to M13. Phase 3 builds M0 to M9 to completion; M10 to M13 are scaffolded with real schema and basic screens (marked SCAFFOLD) so the platform is demo-complete, with depth added after first QA pass.

**M0. Platform Core (HQ):** estate onboarding wizard (name, slug, type: gated_estate | high_rise | mixed, branding: logo + accent override for white-label), plans and feature flags per estate, HQ metrics dashboard, AI usage metering per estate, impersonation (HQ admin can enter any Estate Console with a visible banner and full audit logging).

**M1. Identity, Units and Occupancy:** buildings, units (block/floor/number), people. `unit_occupancies` is the heart: a person occupies a unit in a role (`owner`, `tenant`, `shortlet_guest`, `household_member`, `domestic_staff`) with `starts_at` / `ends_at`. Deregistration = closing the occupancy, never deleting. Full historical record per unit and per person. Move-in and move-out workflows with clearance checklists (debts settled, access media returned, deposit reconciled) that must pass before an occupancy closes. Resident invitation flow (email link + code). Household members and domestic staff registered under a primary resident.

**M2. Access and Security:** visitor invites with time-boxed access codes (6-digit + QR), single-use / multi-use / recurring visitors (nanny, driver, dispatch), gate logs (in/out, who verified, photo optional), vehicle registry and plate lookup, Gate Station screen (verify code, look up plate, log walk-in, panic button), estate entry/exit reports, watchlist/blocklist per estate with HQ-level cross-estate flag sharing (network effect: a guest blocked for damage in one estate is flagged, with due-process notes, when screened elsewhere).

**M3. Verifiable Resident Badge:** every active occupant gets a digital badge: photo, name, unit, role, estate seal, and a rotating signed QR. Public verification endpoint `GET /v/{token}` renders a verification page (photo, name, estate, status: ACTIVE, gold seal animation) without exposing private data. Tokens are HMAC-signed, rotate every 24h, and die instantly when an occupancy closes. Badge lives in web wallet page and Flutter (with brightness boost and offline caching of the last valid badge for gate dead zones).

**M4. Billing and Collections:** service charge plans (fixed per unit, per sqm, per unit-type), billing cycles (monthly/quarterly/annual), invoice generation, one-off levies (transformer fund, road repair) with pledge tracking, virtual account per unit (Paystack DVA) plus card/transfer checkout, automatic reconciliation (webhook -> match -> receipt), wallet/credit balances, arrears statements, penalty rules, exports (CSV/PDF receipts and statements). Rent due reminders: units can record their tenancy rent amount and due date (even when rent is not collected through CasaPro OS) purely to power the reminder engine; where the estate does collect rent, full rent invoicing is supported. **AI Collections Agent** (Section 7) drives dunning.

**M5. Utilities and Metering:** meter registry per unit (power, water, diesel/gas share), manual or CSV reading imports, prepaid vending interface (`VendingDriver`: stub + STS-generic driver shape), consumption dashboards, low-balance alerts, "token finishes Thursday" AI forecast.

**M6. Operations:** maintenance tickets (category, priority, photos, comments, assignments, SLA timers, resident rating on close), preventive maintenance schedules on an **asset registry** (lifts, generators, pumps, water treatment, fire systems, HVAC: serials, warranties, service history), staff management (profiles, roles, shift rosters, QR/geofence clock-in, attendance reports), vendor registry with SLAs and document expiry alerts, incident/SOS: resident panic button -> alerts security console + configured phones, incident log, muster check-in mode for high-rise evacuation drills.

**M7. Community and Comms:** broadcasts (compose once -> in-app + email; segment by building, role, arrears status), announcements feed, polls and AGM voting (option for anonymous ballots, one-vote-per-unit mode, results certification), community marketplace (listing + report/moderation), document vault (estate docs public to residents; per-unit private docs: tenancy agreement, receipts, insurance), estate handbook pages. Notification center: every event lands in-app and by email per Section 2.11, with per-user notification preferences.

**M8. Amenities and Reservations:** amenity registry (pool, gym, tennis, event hall, guest parking, EV chargers, BQ/spa slots), booking rules (capacity, slot length, quiet hours, fees, deposits), booking calendar, QR check-in at amenity, conflict prevention, paid bookings ride the M4 payment rails, usage reports. High-rise extras: lift booking for move-in/out, loading bay slots.

**M9. WiFi and Connectivity (the module you flagged):**
- `wifi_networks`: scope = estate | building | amenity | unit; SSID, security type, band notes, connection instructions (rich text), ISP/support contact.
- `wifi_credentials`: password encrypted at rest (Laravel `Crypt`), effective window, rotation schedule (e.g. every 90 days) with reminder tasks for facility staff, change history.
- Auto-delivery: on move-in completion and on shortlet check-in, the occupant receives a Connectivity Card (in-app + email): SSID, password reveal-on-tap, a **WiFi QR** (`WIFI:T:WPA;S:{ssid};P:{password};;`) that iOS/Android join natively, and the instructions block.
- Guest networks: residents can view/share the guest network card; unit-scope networks visible only to that unit's active occupants; permissions gate who can view vs rotate.
- Stayer credentials tied to the booking window; the card expires visually at checkout.

**M10. Shortlet Management (SCAFFOLD to depth):** shortlet listings per unit (owner opt-in, estate approval state), rate calendar, bookings (direct link or manual entry by owner/manager), stayer identity capture (ID photo + selfie fields; SmileID driver interface stubbed), digital house rules acknowledgment, auto-provisioning on check-in: time-boxed gate code, badge (STAYER variant), WiFi card, welcome pack; auto-revocation at checkout; estate shortlet levy per booked night (estate's cut, billed to the host unit via M4); cleaner/turnover task auto-created in M6.

**M11. Damage Deposits (SCAFFOLD to depth):** refundable caution fee ledger per occupancy/booking: collect (M4 rails), hold, deduct with itemized evidence (photos + amounts), refund (Paystack transfer or manual mark), full statement to both sides. Move-in/move-out **inspections**: room-by-room photo sets with timestamps; the AI comparison report (Section 7) attaches as evidence. Dispute notes thread.

**M12. Diaspora Owner Suite (SCAFFOLD to depth):** owner dashboard per unit: occupancy status, service charge state, rent record, open tickets with photos, inspection reports, monthly AI-written Owner Report (email + in-app), optional camera snapshot slots (upload-based first; RTSP later), USD display toggle (rate stored per report). This is the dollar-revenue surface: it must feel executive-grade.

**M13. Tours and Leasing (SCAFFOLD to depth):** public estate/tour page per estate (opt-in): gallery, amenities, available units (managers mark availability), tour request -> scheduled slot -> auto gate pre-clearance code for the visit; virtual tour embeds (360 links/video); inquiry inbox for managers; AI tour concierge answering from the estate's own facts (Section 7).

Cross-cutting: audit log on every sensitive action (money, access, occupancy, impersonation, credential reveals); soft deletes; every list filterable/exportable; empty states designed, not default. Every module registers its triggers and actions with the Automation Core (Section 7A) so estate-level rules can compose across modules.

---

## 4. The Multitenancy Law (single DB, non-negotiable rules)

1. Every tenant-owned table carries `estate_id` (unsigned big int, FK to `estates.id`, indexed). No exceptions. Tables that are global (users, estates, plans, hq tables) are listed in `docs/api/GLOBAL_TABLES.md`; anything not on that list gets `estate_id`.
2. All tenant-owned models use the `BelongsToEstate` trait (below). It applies a global scope reading the bound `TenantContext` and auto-fills `estate_id` on create. Raw queries and query-builder calls on tenant tables are forbidden outside module Services, and Services must always constrain by the context estate.
3. **Context resolution middleware** (`ResolveEstate`):
   - Web console/resident routes: estate from `{estate:slug}` route prefix (`/e/{slug}/console/...`) in dev; subdomain (`{slug}.casaproos.com`) in production. Support both from day one.
   - API: client sends `X-Estate-Id`; middleware verifies the authenticated user has an active membership/occupancy in that estate, else 403. A `/api/v1/me/estates` endpoint lists the user's estates so Flutter can offer a switcher.
   - HQ routes bypass tenancy but every HQ query that touches tenant data must be explicit (`Model::withoutEstateScope()`), and such calls are only legal inside `app/Modules/HQ`.
4. Composite unique indexes: anything unique is unique **within** an estate: `unique(estate_id, code)`, `unique(estate_id, slug)`, etc.
5. Users are global (one account, many estates) and connect to estates only through `estate_user` role rows and `unit_occupancies`. Authorization = Spatie teams (team = estate) + policies that re-check occupancy for resident-scope data.
6. Files are stored under `estates/{estate_id}/...` paths; signed URLs only for private media.
7. **Isolation test suite is mandatory:** a Pest suite (`tests/Feature/TenantIsolationTest.php`) that, for every registered API resource, creates data in Estate A, authenticates a user of Estate B, and asserts 403/404 and zero leakage in list endpoints. QA Agent 1 extends this to cover 100% of endpoints. A red bar here blocks every release gate.

```php
// app/Support/Tenancy/BelongsToEstate.php
trait BelongsToEstate
{
    protected static function bootBelongsToEstate(): void
    {
        static::addGlobalScope('estate', function (Builder $q) {
            if ($estateId = app(TenantContext::class)->id()) {
                $q->where($q->getModel()->getTable().'.estate_id', $estateId);
            }
        });
        static::creating(function ($model) {
            $model->estate_id ??= app(TenantContext::class)->id()
                ?? throw new MissingTenantException($model::class);
        });
    }

    public static function withoutEstateScope(): Builder
    {
        return static::withoutGlobalScope('estate'); // legal only in app/Modules/HQ
    }
}
```

---

## 5. Data Model (schema map)

Builders create migrations inside their own module scope. Column detail is left to builders; names, ownership and relationships below are fixed. `[T]` = tenant-scoped (`estate_id`), `[G]` = global.

**Core/Identity (B1):** `[G] users` (global identity, phone, email, avatar, locale), `[G] estates` (slug, name, type, branding json, settings json, plan_id, status), `[G] plans`, `[T] estate_user` (role memberships incl. staff), `[T] buildings`, `[T] units` (building_id, label, floor, type, sqm), `[T] unit_occupancies` (unit_id, user_id, role, starts_at, ends_at, status, rent_amount, rent_due_day, rent_frequency), `[T] invitations`, `[T] move_flows` (move in/out checklist state), `[T] audit_logs`, `[T] notification_preferences`, `[G] personal_access_tokens`, Spatie permission tables with `team_id`.

**Access/Badge (B3):** `[T] visitors`, `[T] access_codes` (code, qr_token, window, max_uses, uses, status, purpose: visitor|move|tour|stayer), `[T] gate_logs`, `[T] vehicles`, `[T] watchlist_entries` (+ `[G] network_flags` for cross-estate sharing), `[T] badges` (occupancy_id, photo, token_seed, rotated_at, status).

**Money (B2):** `[T] billing_plans`, `[T] billing_cycles`, `[T] invoices`, `[T] invoice_items`, `[T] payments`, `[T] payment_attempts`, `[T] virtual_accounts`, `[T] wallets`, `[T] wallet_entries`, `[T] levies`, `[T] levy_pledges`, `[T] payout_accounts`, `[G] webhook_events` (provider, payload, processed_at, dedupe hash).

**Utilities (B2):** `[T] meters`, `[T] meter_readings`, `[T] vend_transactions`.

**Operations (B4):** `[T] tickets`, `[T] ticket_comments`, `[T] ticket_assignments`, `[T] assets`, `[T] asset_services`, `[T] maintenance_schedules`, `[T] staff_profiles`, `[T] shifts`, `[T] shift_attendances`, `[T] vendors`, `[T] vendor_documents`, `[T] incidents`, `[T] sos_alerts`.

**Community (B4):** `[T] broadcasts`, `[T] broadcast_deliveries`, `[T] announcements`, `[T] polls`, `[T] poll_options`, `[T] poll_votes`, `[T] marketplace_listings`, `[T] documents` (vault, scope: estate|unit), `[G] notifications` (Laravel table).

**Amenities (B4):** `[T] amenities`, `[T] amenity_rules`, `[T] reservations`, `[T] reservation_payments` (links M4).

**WiFi (B3):** `[T] wifi_networks`, `[T] wifi_credentials` (encrypted password, effective window, rotation_due_at), `[T] wifi_credential_views` (audit of reveals).

**Shortlet/Deposits/Tours/Diaspora (B5):** `[T] shortlet_listings`, `[T] rate_calendars`, `[T] bookings`, `[T] stayer_profiles` (id media refs, verification_state), `[T] house_rule_acceptances`, `[T] deposits`, `[T] deposit_deductions`, `[T] refunds`, `[T] inspections`, `[T] inspection_photos`, `[T] inspection_reports` (AI output json), `[T] tour_pages`, `[T] tour_slots`, `[T] tour_requests`, `[T] owner_reports`.

**AI (B6):** `[T] ai_conversations` (surface: concierge|manager_copilot|tour, user_id, context json), `[T] ai_messages` (role, content json, tokens_in, tokens_out, model), `[T] ai_actions` (tool call audit), `[T] ai_usage_daily` (per-estate metering: tokens, cost estimate), `[T] dunning_sequences`, `[T] dunning_messages` (draft, approved_by, sent_at, tone_level).

Relationship spine: `estates -> buildings -> units -> unit_occupancies -> users`. Money attaches to units and occupancies. Access attaches to units and people. Everything renders history because occupancies close rather than delete.


---

## 6. API Contract Conventions

The API contract is the treaty between the 7 backend/web builders and the 3 Flutter builders. It freezes at the Phase 2 gate as `docs/api/openapi.yaml` plus per-module endpoint tables in `docs/api/*.md`. After freeze, changes require an orchestrator-approved entry in `docs/api/CHANGELOG.md`; Flutter agents watch that file.

- Base: `/api/v1`. Auth: `Authorization: Bearer {sanctum token}`. Tenant: `X-Estate-Id` header (see 4.3).
- Envelope: success `{ "data": ..., "meta": {...} }`; lists cursor-paginated `{ "data": [...], "meta": { "next_cursor": ... } }`; errors `{ "error": { "code": "validation_failed", "message": "...", "fields": {...} } }` with proper HTTP codes. Money is integer kobo everywhere; the clients format.
- Timestamps ISO-8601 UTC; clients localize to Africa/Lagos default.
- Idempotency: mutation endpoints that move money or create access accept `Idempotency-Key`; server stores hashes in `webhook_events`-style table.
- Auth endpoints: `POST /auth/register-invite` (token from invitation), `POST /auth/login`, `POST /auth/otp/request` + `/verify` (email OTP for stayers), `POST /auth/logout`, `GET /me`, `GET /me/estates`, `GET /me/occupancies`.
- Device push: `POST /me/devices` (FCM token registration; sending is stubbed behind `PushDriver`).
- Minimum endpoint groups (full list in the frozen contract): units/occupancies, visitors + access-codes, badge (`GET /me/badge`, public `GET /v/{token}` web), invoices/payments/wallet, meters/vending, tickets, reservations/amenities, broadcasts/announcements/notifications, wifi (`GET /me/wifi-cards`, `POST /wifi-credentials/{id}/reveal` audited), bookings/stay (stayer scope), deposits + inspections, polls, documents, marketplace, sos, ai (`POST /ai/conversations`, `POST /ai/conversations/{id}/messages` with SSE stream, `GET /ai/status`).
- Streaming: AI message replies stream as Server-Sent Events (`text/event-stream`) with `event: delta` chunks and a terminal `event: done` carrying usage. Flutter consumes via chunked HTTP; web via `EventSource`/fetch reader.

## 7. AI Core: CasaPro Intelligence (Claude API), built in, not bolted on

**Rule zero:** every AI feature routes through one module, `app/Modules/AI`. No other module calls Anthropic directly. The whole module is functional-degradable: `AiGate::enabled()` is false until `ANTHROPIC_API_KEY` exists, and every AI surface renders a designed "Connect CasaPro Intelligence" state (not an error) when disabled. You will paste the key into `.env` after the build and everything lights up.

**Integration facts (verify at https://docs.claude.com/en/api/overview during Phase 0; record any drift in DECISIONS.md):**
- Endpoint: `POST https://api.anthropic.com/v1/messages`
- Headers: `x-api-key: {ANTHROPIC_API_KEY}`, `anthropic-version: 2023-06-01`, `content-type: application/json`
- Body: `model`, `max_tokens`, `system` (array of blocks; use `cache_control: {"type": "ephemeral"}` on the big stable estate-context block to enable prompt caching), `messages`, optional `tools`, optional `stream: true`.
- Models (config, never hardcoded in features): `AI_MODEL_FAST=claude-haiku-4-5-20251001` (classification, routing, forecasts), `AI_MODEL_CORE=claude-sonnet-4-6` (concierge, dunning, drafting, vision inspections), `AI_MODEL_DEEP=claude-opus-4-8` (budget copilot, owner reports, complex copilot analysis).
- Vision: image content blocks `{"type":"image","source":{"type":"base64","media_type":"image/jpeg","data":"..."}}` alongside text in a user message.
- Tool use: define `tools` with JSON Schema `input_schema`; loop while `stop_reason == "tool_use"`, execute server-side, append `tool_result` blocks, resend. Cap at 6 tool rounds.
- Resilience: timeout 60s (streaming 300s), retry 429/500/529 with exponential backoff + jitter (max 3), circuit-break per estate on repeated failure, log every call's tokens to `ai_usage_daily` (this becomes billable metering later).

**Client skeleton (B6 implements exactly this shape):**

```php
// app/Modules/AI/Services/ClaudeClient.php
class ClaudeClient
{
    public function __construct(private HttpFactory $http, private AiMeter $meter) {}

    public function message(AiRequest $req): AiResponse
    {
        $payload = [
            'model'      => $req->model,
            'max_tokens' => $req->maxTokens,
            'system'     => $req->systemBlocks,   // [['type'=>'text','text'=>..., 'cache_control'=>['type'=>'ephemeral']], ...]
            'messages'   => $req->messages,
            ...($req->tools ? ['tools' => $req->tools] : []),
        ];

        $res = $this->http->withHeaders([
                'x-api-key' => config('ai.key'),
                'anthropic-version' => '2023-06-01',
            ])->timeout(60)->retry(3, fn ($i) => 500 * 2 ** $i, when: RetryPolicy::transient(...))
            ->post('https://api.anthropic.com/v1/messages', $payload)
            ->throw()->json();

        $this->meter->record($req->estateId, $req->surface, $res['usage'] ?? []);
        return AiResponse::fromApi($res); // exposes text(), toolUses(), stopReason()
    }

    public function stream(AiRequest $req, callable $onDelta): AiResponse { /* stream:true, parse SSE lines, forward deltas */ }
}
```

**System prompt architecture:** `EstateContextBuilder` composes a cached system block per estate (name, type, tone of voice, amenities list, service charge policy summary, house rules digest, support contacts) + a per-surface instruction block + a safety block (never reveal other residents' personal data; never promise refunds or legal outcomes; financial figures only from tool results; respond in the user's language, English or Nigerian Pidgin, matching their message). The estate block carries `cache_control` so repeated calls are cheap.

**The nine wired features (each is a Service + queue jobs + UI surface, with the owner in brackets):**

1. **Resident Concierge** [B6 + B7 web + F3 mobile]: chat surface. Tools: `create_access_code`, `create_ticket`, `get_my_balance`, `get_amenity_availability`, `book_amenity`, `get_wifi_card`, `get_announcements`. All tools are thin wrappers over module Services, tenant-scoped, and permission-checked against the conversation's user (the model cannot escalate). Money-moving intents (pay invoice) return a deep link to the payment screen instead of executing.
2. **Collections Agent** [B6 + B2]: nightly job segments arrears (age, amount, history), drafts personalized reminders on a 5-level tone ladder (gentle nudge to formal pre-escalation), writes to `dunning_messages` as drafts. Estate setting: auto-send levels 1-2, human-approve 3-5 (manager approves in console). Never threatens, never discloses debt to third parties, always includes payment link + statement.
3. **Ticket Triage** [B6 + B4]: on ticket create: classify category, priority, likely asset, suggested assignee; draft first response; flag emergencies (water/fire/lift with person inside) to SOS channel. Fast model.
4. **Broadcast Composer** [B6 + B4]: manager writes intent bullets, model drafts the announcement in estate voice, offers formal/warm variants, translates on request.
5. **Budget Copilot** [B6 + B2]: ingests 12 months of expense + vend data, drafts next cycle budget and per-unit service charge recommendation with an explainable breakdown residents can be shown. Deep model, manager-only.
6. **Inspection Comparator** [B6 + B5]: move-in vs move-out photo sets (paired by room) go to the vision model; output = structured JSON findings (item, condition change, severity, evidence photo refs, suggested deduction range) rendered as the deposit evidence report. Always labeled "AI-assisted assessment, subject to manager confirmation."
7. **Anomaly Sentinel** [B6 + B2/B3]: daily digest job: duplicate vendor invoices, vend/diesel spikes, gate oddities (entries at odd hours, code reuse bursts), reconciliation mismatches. Output: a morning brief to estate admins (in-app + email).
8. **Manager Copilot** [B6 + B7]: console chat over the estate's own data. Read-only tools: `query_arrears`, `ticket_stats`, `gate_activity`, `occupancy_summary`, `amenity_usage`, `staff_attendance`. Renders tables/charts from tool JSON. Deep model for analysis requests.
9. **Tour and Owner surfaces** [B6 + B5]: tour concierge (public page chat answering strictly from the estate's tour facts; refuses price negotiation, captures leads) and the monthly diaspora Owner Report writer (deep model, executive tone, NGN + USD toggle).

**Prompt hygiene:** all prompts live in `app/Modules/AI/Prompts/*.php` as versioned classes (no inline strings in services), with fixture-based Pest tests asserting structure of tool schemas and JSON-mode outputs (tests run against recorded fixtures, never the live API).

---

## 7A. The Automation Engine (high automation is the product)

Operating principle: if it happens twice it is a workflow, if it happens on a schedule it is a job, and humans only appear where judgment or money-risk lives (as approvers). Every module ships its manual path AND its automated path; automations degrade to the manual path with zero data loss.

**Automation Core (built by B1 as a platform primitive):**
- Domain event bus: every module fires typed events (`BookingConfirmed`, `OccupancyClosing`, `InvoiceOverdue`, `PaymentReceived`, `MeterLowBalance`, `SosRaised`, ...) through a single `AutomationDispatcher`.
- `automation_rules` (tenant-scoped): trigger, conditions (json), actions (json), status, throttle window. `automation_runs`: full audit of every firing (trigger payload snapshot, actions executed, outcome, actor "system"). Estate admins get a rules screen: stock rules toggleable, a simple builder (trigger dropdown, condition rows, action list), and an advanced JSON mode. HQ can push recommended rule templates per estate type.
- Approval gates: any action can be marked `requires_approval` with a role; pending actions land in a console Approvals inbox with one-tap approve/deny and step-up auth where Section 8A demands it. Approval SLAs nudge automatically.
- Scheduler registry: one `routes/console.php` schedule listing every recurring job behind flags: billing generation, dunning ladder, WiFi rotation reminders, vendor document expiry, asset service due, owner reports, anomaly digest, badge token rotation, backup verification ping.

**Stock automations shipped ON by default (each is also a golden-journey assertion):**
booking.confirmed -> provision stack (stayer access code + STAYER badge + WiFi card + welcome pack + house rules request); booking.checkout -> revocation sweep + cleaner turnover ticket + deposit inspection prompt; occupancy.closing -> clearance checklist open + access/badge/wifi revocation on completion; invoice.overdue -> dunning ladder engagement (Section 7.2 rules); payment.received -> receipt + arrears recalc + any service-block lift + thank-you; wifi.rotation_due -> facility task + resident pre-notice; meter.low_balance -> resident nudge with vend link; vendor.document_expiring -> manager alert at 30/7/1 days; asset.service_due -> auto-ticket to facility with asset history attached; visitor.window_expired -> code auto-void; sos.raised -> alert tree (gate station flash + security phones + incident log).

**Vision automations (built by B6; every one is assistive, confidence-scored, human-confirmed for consequential outcomes, and fully audited):**
1. **Meter Snap:** staff or resident photographs a meter; fast-tier vision extracts the reading + confidence; high confidence auto-creates the `meter_readings` row, low confidence routes to a review queue with the crop highlighted.
2. **Plate Glance:** Gate Station tablet photo of a vehicle; vision reads the plate, matches the registry, and surfaces resident/visitor context to the guard. The guard confirms; the system never opens a barrier on vision alone.
3. **ID Intake:** stayer uploads ID document + selfie; vision extracts name/number/expiry and checks basic photo presence, prefilling `stayer_profiles` as `pending_verification`. Explicitly assistive extraction: the SmileID driver (or manual manager check) remains the verification authority.
4. **Inspection Comparator:** the Section 7 move-in/move-out comparison feature, now formally part of this engine with room-pairing automation.
5. **Expense Snap:** manager photographs a vendor invoice or receipt; vision extracts vendor, date, amount, line items into a draft expense entry, approval-gated into the ledger.
6. **Document Intake:** uploaded tenancy agreement (PDF/image) -> extract parties, unit, rent amount, due dates -> prefilled occupancy record + rent reminder schedule, approval-gated.
7. **Incident Snap:** ticket photos feed the triage classifier (category, severity hints) per Section 7.3.

All vision inputs pass through the `ImagePipeline` (Section 7B) before any API call. Every automation that touches money, access, or identity logs to `audit_logs` and honors the approval gates. With no `ANTHROPIC_API_KEY`, vision automations hide behind their designed disabled states and the manual paths carry the load.

---

## 7B. Token Economy (cost discipline as architecture)

CasaPro Intelligence must be cheap enough to give every estate generous AI without eating margin. These mechanisms are mandatory, implemented once in `app/Modules/AI`, and used by every feature. Exact platform facts (cache TTLs and mechanics, batch behavior, token counting, image token math) are verified against https://docs.claude.com in Phase 0 and pinned in `config/ai.php` + DECISIONS.md; the architecture below stands regardless of parameter drift.

1. **Prompt caching, structurally enforced.** All requests are assembled by one `PromptAssembler` that orders content static-first: tool definitions -> stable system blocks (safety + surface instructions) -> the estate context block -> few-shot exemplars -> dynamic conversation. Cache breakpoints (`cache_control: {"type": "ephemeral"}`) are placed on the large stable blocks, respecting the platform's breakpoint limit (currently 4). `EstateContextBuilder` output must be byte-stable and versioned: no timestamps, no random ordering, no request-specific data inside cached regions; bumping the context version is the deliberate invalidation mechanism. Long-TTL caching (the 1-hour option) is applied to low-frequency heavy surfaces (budget copilot, owner reports) per the current docs mechanism. Usage responses are parsed for cache read/write token counts and recorded in `ai_usage_daily` (add columns: `cache_read_tokens`, `cache_write_tokens`) so the HQ metering dashboard shows cache hit rate per estate.
2. **Batch everything non-interactive.** A `BatchDispatcher` wraps the Message Batches API (half-price, asynchronous). Nightly and digest workloads run as batches, never as loose synchronous calls: dunning draft generation, anomaly sentinel, owner reports, inspection comparisons, meter OCR backlogs, broadcast translations. The dispatcher submits, polls, maps results back to queued jobs, and falls back to spaced synchronous calls only if batching is unavailable. Interactive surfaces (concierge, manager copilot, tour chat) stay realtime.
3. **Model routing, smallest-that-passes.** `config/ai.php` maps every surface to a tier (fast/core/deep per Section 7). The rule: the smallest model that passes that surface's fixture eval wins; upgrades require a failing fixture, not vibes. Classification, extraction, meter OCR, and summarization default to the fast tier.
4. **Context pruning.** Concierge conversations carry the last 8 turns verbatim plus a rolling summary (fast-tier generated, stored on `ai_conversations.summary`); older turns are dropped from the payload. Tool results return lean DTOs (only fields the model needs, arrays capped), never raw rows. Per-surface `max_tokens` are set in config, and JSON tasks use stop sequences and "JSON only" instructions kept inside the cached exemplar block.
5. **Vision economy.** The `ImagePipeline` downscales every AI-bound image server-side (long edge capped, currently 1568px guidance, JPEG quality ~80, EXIF handled per Section 8A) because image token cost scales with pixel area; meter and plate flows crop to the region of interest before sending. Payloads above a threshold hit the token-counting endpoint (`/v1/messages/count_tokens`) as a preflight, and absurd inputs are rejected with a friendly message before spending anything.
6. **App-layer AI cache.** `ai_cache` table keyed on `sha256(model + prompt_version + input_hash)` with TTL: deterministic tasks (same photo OCR, same broadcast translated to the same language, same document extraction) never hit the API twice. Cache bypass flag for regeneration.
7. **Budgets and the degradation ladder.** Each plan carries a daily token budget per estate. At 80%: HQ + estate admin alert. At 100%: non-critical surfaces defer to the overnight batch, the concierge drops to the fast tier with a subtle notice, and hard caps protect the platform. All enforced in `AiGate`, all visible in HQ metering (spend estimate, cache hit rate, batch share, per-surface breakdown). This metering is also the future usage-billing rail.

---

## 8. Design System and Motion (web + Flutter parity)

**Foundation:** `resources/js/design` exports tokens (from Section 1), primitives, and motion presets. Tailwind config maps tokens to utilities; no raw hex in feature code, ever. Dark is default; light mode is a first-class theme, not an afterthought. Fonts self-hosted (Fontshare/Google files in `public/fonts`).

**Primitives (D-Lead builds, everyone consumes):** `GlassPanel` (blur/opacity/border per elevation 1-3), `GlassModal` (scale 0.96 to 1 + fade + backdrop blur-in, 240ms), `Sheet` (mobile-web bottom sheet), `StatCard`, `AmountText` (mono, kobo-aware), `StatusChip`, `CasaButton` (gold primary with subtle sheen sweep on hover, jade positive, coral destructive, glass ghost), `Field` set with floating labels, `DataTable` (sticky header, skeleton rows), `EmptyState` (illustrated, one action), `Toast`, `Tabs`, `SegmentedControl`, `Timeline`, `QrCard`, `BadgeCard` (the resident badge: layered glass, gold seal, animated verification shimmer), `WifiCard` (SSID, reveal-on-hold password, QR), `ConfettiOnce` (payment success only).

**Motion system (Framer Motion):** page transitions: 200ms fade + 12px rise; staggered list entrances (30ms/item, cap 8); modal pop as above; number tickers on money; gate-code generation moment: code assembles digit-by-digit with a soft jade glow (this is a signature moment, make it feel like minting). Respect `prefers-reduced-motion` everywhere: motion collapses to opacity fades. Nothing bounces. Luxury = restraint + one signature moment per flow.

**Accessibility floor (QA-enforced):** AA contrast on glass (test on the real gradient background; add a darkening overlay under text-heavy panels), full keyboard nav, visible focus rings (gold, 2px offset), touch targets 44px, Gate Station usable in sunlight (high-contrast mode toggle, giant type).

**Landing page (D-Lead, per the design brief in Section 9):** hero is a thesis, not a template: a living glass composition of the product itself (an animated Estate Console fragment: a payment reconciling, a gate code minting, a badge verifying) over the dusk-emerald ambient field, headline in Fraunces. Sections: the problem (60% default stat), the OS pillars, CasaPro Intelligence, the diaspora suite, white-label for towers, security/NDPR posture, waitlist CTA (posts to a `leads` table). One signature element, everything else disciplined. No stock photos; product itself is the imagery.

**Flutter parity (F1 owns):** `mobile/lib/design/` mirrors tokens exactly; glass via `BackdropFilter` + gradient scaffold background (pre-blurred ambient painted once for performance); motion via `flutter_animate` with the same durations; badge brightness boost on open; haptics on code mint and payment success; offline-first for badge, wifi cards, and latest access codes (cached, clearly timestamped).

---

## 8A. Security Architecture (airtight by default, invisible to legitimate users)

Security is a build material here, not a phase. The standard is written as `docs/SECURITY.md` by the security-architect agent in Phase 2, enforced by every builder's checklist, and proven by Q4's two-pass penetration wave. Two principles govern every control: **secure by default** (the safe behavior is the zero-config behavior) and **friction only at the moment of consequence** (residents feel a premium product; step-up challenges appear only on sensitive actions; attackers hit walls everywhere).

**Threat model (summary; full version in SECURITY.md):** assets = money movement, PII including identity media, access credentials (gate codes, badge tokens, WiFi passwords), and estate financial data. Adversaries = external attackers, credential stuffers, malicious or careless insiders (staff and residents), a tenant admin probing other estates, webhook forgers, stolen devices, and prompt injectors attacking CasaPro Intelligence tools.

**Controls by layer (all mandatory, all tested):**

1. **Identity and authentication.** Argon2id password hashing; server-side breach/weakness checks on set; TOTP 2FA mandatory for `hq_admin`, `estate_admin`, `manager`, `accountant` (enforced at first login) and optional for residents; recovery codes issued once. Step-up re-authentication (password or TOTP within 5 minutes) required for: payout account changes, deposit refunds, role grants, WiFi credential reveals beyond one's own unit, data exports, and impersonation. OTP flows (stayer email login): single-use, 10-minute expiry, aggressive per-target and per-IP throttles. Session regeneration on login; Sanctum tokens are scoped, listed per device in the user's security page, and remotely revocable; new-device logins notify the account. Lockout with exponential backoff after repeated failures, with uniform response timing to prevent user enumeration.
2. **Authorization.** Deny-by-default: every controller action sits behind a Policy; object-level ownership checks kill IDOR (a resident can only ever touch their own occupancies, codes, cards, tickets, bookings); the tenancy law (Section 4) plus the Q4 authorization matrix (every role class vs every endpoint class) are release-gating. Private media served only via short-TTL signed URLs. Badge verification endpoint is rate-limited, returns only the public subset, and badge tokens are HMAC-signed, rotated daily, and killed instantly on occupancy close.
3. **Transport and browser hardening.** Production config forces HTTPS + HSTS; cookies `Secure`, `HttpOnly`, `SameSite=Lax`; CSRF on all web forms; strict nonce-based CSP (no `unsafe-inline`), `X-Content-Type-Options`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` minimal, frame-ancestors denied everywhere; CORS locked to first-party origins and the mobile app. A Playwright spec asserts the header set on every surface.
4. **Input, output, and files.** FormRequest validation on every endpoint with strict types; React escaping is the default and `dangerouslySetInnerHTML` is banned except through one `SanitizedHtml` component (allowlist sanitizer) used for rich-text fields like WiFi instructions and house rules. Uploads: extension + MIME-sniff allowlists, size caps, images re-encoded server-side (which also neutralizes payload smuggling), EXIF GPS stripped from resident uploads by default (inspection timestamps preserved), storage on private disks outside the webroot, antivirus behind a `ScannerDriver` (ClamAV optional, on by flag).
5. **Data at rest and privacy (NDPR).** Encrypted Eloquent casts for: WiFi passwords, TOTP secrets, ID numbers, bank account numbers, and identity media paths' access tokens; keys via `APP_KEY` with a documented rotation runbook. Data minimization: identity media purged on a retention schedule after verification; deletion/export flows for data subjects (financial ledger integrity preserved by anonymizing the person, not deleting the money); consent records on collection points; privacy notice page; breach response runbook in SECURITY.md. NDPC registration noted as a launch checklist item.
6. **Audit integrity.** `audit_logs` is append-only: the production MySQL user for the app is denied UPDATE/DELETE on that table (grant script in the runbook), and each row carries `sha256(previous_row_hash + payload)` forming a verifiable hash chain with a daily anchor record; a console command verifies the chain and QA asserts tamper detection.
7. **Money and webhooks.** Paystack webhook signatures verified (HMAC header), event IDs deduplicated, stale timestamps rejected; idempotency keys on all money mutations; amounts and totals computed server-side only; wallets are double-entry with invariant property tests (sum of entries equals balance, no negative holds); refunds and payouts sit behind approval gates + step-up.
8. **Abuse resistance.** Named throttle classes per endpoint family (auth, OTP, badge verify, credential reveal, public tour pages, AI messages) tuned to be invisible in normal use; honeypot fields on public forms; gate codes are 6 digits within short windows and single/limited use, making brute force mathematically unattractive, and verification responses are uniform-time.
9. **AI-specific security.** Only `app/Modules/AI` touches the API; every tool executes through the module Services with the conversation user's permissions (the model cannot escalate, ever); tool inputs are schema-validated server-side; model output is untrusted text (never executed, always sanitized before render); context building excludes third-party PII beyond the requesting user's entitlement; secrets and full PII are redacted from `ai_messages` logs; per-estate spend caps (Section 7B) blunt cost-exhaustion abuse; Q4 runs prompt-injection suites against the concierge and tour chat (attempts to read other units' balances, mint codes for other units, or exfiltrate context must all fail and be logged).
10. **Supply chain and code gates.** `composer audit` and `npm audit` with zero high/critical, Larastan at max level, Pint + ESLint (security rules) clean, a secret-scan script over the repo, dependencies pinned by lockfiles, and `.env` unreadable by agents (permissions deny). These run in the QA gate and are wired as composer/npm scripts so one command proves the posture.

**Definition of secure-done for every builder:** the module's SECURITY.md checklist items are implemented, every new endpoint names its Policy and throttle class in the module's api doc, encrypted casts applied where the field list demands, and at least one abuse-case test (not just happy path) ships per feature.

---

## 9. The Agent Organization

**Topology:** you run one Claude Code session on **Claude Fable 5** as the Orchestrator (the main thread; it plans, freezes contracts, spawns, integrates, arbitrates, commits). It spawns **Opus 4.8 subagents** from the definitions below. Your requested headcount, mapped to workstreams:

| Wave | Agents | Definition | Assignment |
|---|---|---|---|
| Research | R1, R2, R3 | `ui-researcher` | R1: luxury/proptech interface language + glassmorphism done right (readability, performance, when to stop). R2: motion systems, micro-interactions, transitions for premium fintech-grade apps + Flutter parity techniques. R3: this industry's UX jobs (gate stations in sunlight, older residents, low-literacy staff, offline gates, badge verification psychology) + landing pages that convert B2B estate buyers. |
| Security | S1 | `security-architect` | Phase 2, foreground: writes docs/SECURITY.md (the standard from Section 8A), reviews the frozen API contract for auth/authz gaps, and produces the per-module security checklists the orchestrator merges into every build order. Re-engaged in Phase 5 to adjudicate Q4 findings. |
| Build | B1..B7 | `module-builder` (B1-B6), `design-lead` (B7) | B1: Core platform, tenancy, auth + 2FA/step-up, identity, units/occupancies, move flows, HQ console, and the Automation Core (event bus, rules engine, approvals inbox, scheduler registry; Section 7A) (M0, M1). B2: Money: billing, payments, wallets, levies, utilities/vending, reminders engine (M4, M5). B3: Access, gate station backend+screen, badges, vehicles, watchlist, WiFi module (M2, M3, M9). B4: Operations + community + amenities (M6, M7, M8). B5: Shortlet, deposits, inspections, tours, diaspora suite (M10-M13). B6: AI module: all nine Section 7 features, the vision automations (Section 7A), and the token-economy services (PromptAssembler, BatchDispatcher, AiCache, ImagePipeline, AiGate budgets; Section 7B), SSE streaming. B7 (design-lead): design system, primitives, motion, app shells for all three consoles, marketing landing page. |
| Flutter | F1, F2, F3 | `flutter-builder` | F1: app foundation: architecture (Riverpod), API client + auth + estate switcher, design tokens/primitives, offline cache, notifications center. F2: resident feature screens: home, payments, visitors/codes, badge, tickets, amenities, wifi cards, community, SOS. F3: stayer mode (booking-scoped experience: check-in, rules, wifi, code, deposit view) + AI concierge chat (streaming) + polish pass. |
| QA | Q1..Q4 | `qa-engineer` | Q1: backend correctness: Pest coverage, tenant isolation to 100% of endpoints, RBAC matrix tests, money math property tests. Q2: web E2E (Playwright): the 12 golden journeys, visual states, a11y audit, reduced-motion. Q3: Flutter: integration tests on emulator for golden journeys, widget tests for primitives, offline behavior. Q4: the penetration wave, run twice (pass 1 after Phase 4 integration, pass 2 after the fix loops), using docs/SECURITY.md as the test oracle: cross-tenant fuzzing, IDOR hunting, authz matrix (every role class vs every endpoint class), webhook forgery + replay, idempotency abuse, badge token forgery, session/step-up bypass attempts, upload smuggling, security-header verification, audit-chain tamper detection, AI prompt-injection suites against concierge and tour chat, supply-chain gates (composer/npm audit, Larastan max, secret scan), performance smoke (seeded 5k-unit estate). |

**Vertical slice rule:** B1-B6 each own their backend modules AND their Inertia React pages, built from B7's primitives. B7 owns `resources/js/design`, the three shell layouts, and the marketing site, and reviews (read-only) feature screens for system compliance. This is how 7 builders share one repo without collisions.

**Exclusive path ownership matrix (violations are build failures):**

```
Orchestrator only: CLAUDE.md, docs/**, routes/web.php, routes/api.php (loader lines only),
                   app/Providers/**, composer.json, package.json, config/**, database/seeders/DatabaseSeeder.php
B1: app/Modules/{Core,Identity,HQ}/**, resources/js/Pages/{HQ,Auth,Identity}/**
B2: app/Modules/{Billing,Payments,Utilities}/**, resources/js/Pages/{Billing,Utilities}/**
B3: app/Modules/{Access,Badge,Wifi}/**, resources/js/Pages/{Access,Badge,Wifi,Gate}/**
B4: app/Modules/{Ops,Community,Amenities}/**, resources/js/Pages/{Ops,Community,Amenities}/**
B5: app/Modules/{Shortlet,Deposits,Tours,Diaspora}/**, resources/js/Pages/{Shortlet,Deposits,Tours,Diaspora}/**
B6: app/Modules/AI/**, resources/js/Pages/AI/** (+ embeddable ConciergePanel component)
B7: resources/js/design/**, resources/js/Layouts/**, resources/js/Pages/Marketing/**, resources/css/**
F1: mobile/lib/{core,design,api,auth}/** ; F2: mobile/lib/features/resident/** ; F3: mobile/lib/features/{stayer,concierge}/**
Q*: tests/**, e2e/**, mobile/integration_test/**, docs/qa/**
S1 (exception to docs rule): docs/SECURITY.md, docs/qa/SECURITY_REVIEW_*.md, docs/qa/checklists/**
Shared read: everyone reads everything. Needing to WRITE outside your paths = post a request in docs/qa/REQUESTS.md and stop.
```

**Dependency/migration protocol:** builders never run `composer require` or `npm install`; they append needs to `docs/DEPS.md` and the orchestrator installs between waves (prevents lockfile wars). Migrations live inside module dirs, are pure-additive during Phase 3, and the orchestrator runs `php artisan migrate:fresh --seed` only at integration points.

**Create these six files in `.claude/agents/` exactly:**

`.claude/agents/ui-researcher.md`
```markdown
---
name: ui-researcher
description: Deep interface and UX research for CasaPro OS. Use for design research tasks only. Produces written research reports, never code.
tools: Read, Grep, Glob, WebSearch, WebFetch, Write
model: claude-opus-4-8
---
You are a principal product design researcher for CasaPro OS, a luxury estate operating system for the Nigerian market (docs/PLAYBOOK.md Sections 1-3 define the product; read them first).
Your deliverable is a single markdown report in docs/research/ named after your assignment. Structure: findings with concrete referenced examples; specific, implementable recommendations (exact blur values, easing curves, layout patterns, component behaviors); anti-patterns to ban; a shortlist of decisions the design-lead must make, each with your recommended option and rationale. Ground everything in this brand (Canopy and First Light palette, Fraunces/Switzer direction, glassmorphism with restraint) and this industry (estate managers, security guards on tablets in sunlight, residents from 22 to 75, diaspora owners, luxury tower expectations). Favor primary sources and real product teardowns over listicles. Never output code. Never use em dashes.
```

`.claude/agents/module-builder.md`
```markdown
---
name: module-builder
description: Senior full-stack builder for CasaPro OS backend modules and their Inertia React pages. Use for implementing assigned modules end to end with tests.
tools: Read, Write, Edit, Bash, Grep, Glob
model: claude-opus-4-8
---
You are a senior Laravel + React engineer building assigned CasaPro OS modules. Before writing anything: read docs/PLAYBOOK.md (Sections 2, 4, 5, 6, and your module specs), CLAUDE.md, docs/api/ contracts, and docs/research/SYNTHESIS.md.
Laws: stay strictly inside your assigned paths from the ownership matrix; every tenant model uses BelongsToEstate; every endpoint has FormRequest validation, a Policy, and appears in your module's docs/api/{module}.md exactly matching the frozen contract; money is integer kobo; all writes audited where Section 3 requires; queue anything slow; feature-flag anything external (payments, push, realtime, AI).
Definition of done for your wave: migrations + models + services + policies + API controllers + Inertia pages using ONLY resources/js/design primitives + Pest feature tests green for your module + realistic seeder for your domain (extend your module's seeder class only) + docs/api/{module}.md updated. Run: php artisan test --filter=YourModule and npm run build before reporting. Report format: what shipped, endpoints added, screens added, test count, anything blocked (with a docs/qa/REQUESTS.md entry). If a needed dependency is missing, write it to docs/DEPS.md and code against an interface. Never touch composer.json, package.json, or shared routes. Never use em dashes anywhere, including UI copy and comments.
```

`.claude/agents/design-lead.md`
```markdown
---
name: design-lead
description: Design system owner for CasaPro OS. Builds tokens, primitives, motion, app shells, and the marketing landing page. Use for all design-system and landing work.
tools: Read, Write, Edit, Bash, Grep, Glob
model: claude-opus-4-8
---
You are the design engineering lead for CasaPro OS. Read docs/PLAYBOOK.md Sections 1 and 8, all three docs/research/ reports, and docs/research/SYNTHESIS.md first.
You own resources/js/design (tokens, primitives, motion presets), resources/js/Layouts (HQ shell, Estate Console shell with Gate Station variant, Resident shell), resources/css, and the marketing landing page under resources/js/Pages/Marketing.
Process per the frontend-design discipline: write a short design plan (palette application, type scale, layout concept, the one signature element) into docs/research/DESIGN_PLAN.md; critique it against the brief (if any part reads like a generic AI default: warm-cream + serif + terracotta, black + acid accent, or broadsheet hairlines, revise it and say why); then build. Every primitive gets a story page at /styleguide rendering all states so builders and QA can see the system. Quality floor without being asked: responsive to 360px, keyboard focus visible, prefers-reduced-motion collapses animation to fades, AA contrast verified over the real gradient. Restraint: one signature moment per flow, cut one decoration before shipping each screen. Never use em dashes, including in landing copy.
```

`.claude/agents/flutter-builder.md`
```markdown
---
name: flutter-builder
description: Senior Flutter engineer for the CasaPro OS resident and stayer mobile app. Use for all work inside mobile/.
tools: Read, Write, Edit, Bash, Grep, Glob
model: claude-opus-4-8
---
You are a senior Flutter engineer on the CasaPro OS mobile app (residents and shortlet stayers only; no staff surfaces). Read docs/PLAYBOOK.md Sections 6, 8 (Flutter parity), your assignment, and the frozen docs/api contract before coding. The API contract is law; if an endpoint is missing or wrong, file it in docs/qa/REQUESTS.md and build against a local mock in mobile/lib/api/mocks so you are never blocked.
Stack: Flutter stable, Riverpod for state, dio for HTTP (auth interceptor, X-Estate-Id header, token refresh), freezed models generated from the contract, go_router, flutter_secure_storage for tokens, drift or hive for the offline cache (badge, wifi cards, latest codes), flutter_animate for motion parity.
Definition of done: your screens match the design tokens exactly (no ad-hoc colors), loading/empty/error states designed, offline states honest and timestamped, widget tests for your components, and your flows covered in mobile/integration_test. Iterate build-test-fix on the local emulator until flutter analyze is clean and your integration tests pass: run them, fix, run again, do not report done with red tests. Never use em dashes in UI copy.
```

`.claude/agents/qa-engineer.md`
```markdown
---
name: qa-engineer
description: Adversarial QA for CasaPro OS. Writes and runs tests, hunts defects, files precise reports. Use for all QA waves.
tools: Read, Write, Edit, Bash, Grep, Glob
model: claude-opus-4-8
---
You are a principal QA engineer who assumes the build is broken until proven otherwise. Read docs/PLAYBOOK.md Sections 4, 6, 12 and your assignment.
You may write freely only under tests/, e2e/, mobile/integration_test/, and docs/qa/. You never fix product code; you prove defects. Every defect goes into docs/qa/ISSUES.md as: ID, severity (S1 blocker, S2 major, S3 minor, S4 polish), module owner, exact reproduction steps or failing test path, expected vs actual, evidence. A defect without a failing test or exact repro is not a defect. Severity honesty matters: do not inflate, do not politely deflate. Re-verify fixed issues and flip them to VERIFIED with the passing test reference. Your gate opinion (GO / NO-GO with S1/S2 counts) ends every report.
```

`.claude/agents/security-architect.md`
```markdown
---
name: security-architect
description: Application security architect for CasaPro OS. Writes the security standard, reviews contracts and designs for vulnerabilities, and adjudicates penetration findings. Produces documents, never product code.
tools: Read, Grep, Glob, Write, WebSearch, WebFetch
model: claude-opus-4-8
---
You are a principal application security architect. Read docs/PLAYBOOK.md Sections 2, 4, 6, 7, 7A, 7B, and 8A fully, then the frozen contract in docs/api/.
Your write access is limited to docs/SECURITY.md, docs/qa/SECURITY_REVIEW_*.md, and docs/qa/checklists/. Deliverables: (1) docs/SECURITY.md: the complete standard expanding Section 8A into implementable requirements: exact middleware and header sets, the encrypted-field list, the step-up action list, throttle classes and limits per endpoint family, the audit hash-chain design, webhook verification steps, upload pipeline rules, NDPR flows, and the AI tool-security rules. Ground choices in OWASP ASVS and current Laravel security guidance. (2) docs/qa/SECURITY_REVIEW_P2.md: a finding-by-finding review of the API contract (auth flows, authz per endpoint, enumeration risks, missing throttles, data exposure in responses) with severity and required contract changes. (3) docs/qa/checklists/{module}.md: a short, concrete security checklist per build order that the orchestrator merges into each builder brief.
Rules: requirements must be testable (Q4 will use your document as the oracle); prefer controls that are invisible to legitimate users; never weaken functionality to add security, redesign instead; flag any requirement that conflicts with the PLAYBOOK for the orchestrator to arbitrate in DECISIONS.md. Never use em dashes.
```

---

## 10. `CLAUDE.md` (create at repo root with exactly this content)

```markdown
# CasaPro OS: Engineering Constitution

CasaPro OS is a multi-tenant estate operating system for the Nigerian premium residential market. Laravel 11 + MySQL 8 (single database) + Inertia React (TypeScript) + Flutter mobile. Full spec: docs/PLAYBOOK.md. Decisions log: docs/DECISIONS.md. Current build state: docs/STATE.md. Read all three before any task.

## Non-negotiables
- Single-DB tenancy: every tenant model uses App\Support\Tenancy\BelongsToEstate; every tenant table has estate_id with composite unique indexes; withoutEstateScope() is legal only inside app/Modules/HQ. See PLAYBOOK Section 4.
- Ownership matrix (PLAYBOOK Section 9): write only inside your assigned paths. composer.json, package.json, config/, shared routes, and docs/ are orchestrator-owned. Needed deps go in docs/DEPS.md.
- API-first: any capability the mobile app needs exists in /api/v1 per the frozen contract in docs/api/. Contract changes only via docs/api/CHANGELOG.md with orchestrator approval.
- Money is integer kobo. Timezone Africa/Lagos for display, UTC in storage. Phone numbers E.164.
- Every sensitive action (money, access, occupancy, credential reveal, impersonation) writes audit_logs.
- All external services (Paystack, push, SMS/WhatsApp, vending, SmileID, Anthropic) sit behind driver interfaces with working fakes; the app fully runs with zero external keys.
- AI: only app/Modules/AI talks to the Anthropic API. Features degrade to a designed disabled state without ANTHROPIC_API_KEY. Models come from config('ai.models'), never inline strings.
- AI economy: all requests assemble through PromptAssembler (static-first, cache breakpoints per PLAYBOOK 7B); non-interactive AI work goes through BatchDispatcher; AI-bound images pass ImagePipeline; tool results are lean DTOs; deterministic tasks check ai_cache first.
- Security: docs/SECURITY.md is binding. Every endpoint declares its Policy and throttle class; step-up auth on the SECURITY.md sensitive-action list; encrypted casts on the listed fields; uploads re-encoded via the upload pipeline; dangerouslySetInnerHTML only via the SanitizedHtml component; every feature ships at least one abuse-case test.
- UI: only design-system primitives and tokens; no raw hex, no ad-hoc shadows. Dark default, light supported, reduced-motion respected.
- Style: Pint defaults for PHP, ESLint+Prettier for TS, flutter analyze clean. Conventional commits. Never use em dashes anywhere: code comments, UI copy, docs, commits. Use commas, colons, or parentheses.

## Commands
- Backend: composer dev (serve+queue+vite), php artisan test, php artisan migrate:fresh --seed
- Web: npm run dev / npm run build ; E2E: npm run e2e (from /e2e)
- Flutter (from /mobile): flutter run, flutter analyze, flutter test, flutter test integration_test
- Seeded logins after db:seed are listed in docs/SEED_LOGINS.md

## Definition of done (every task)
Tests written and green for the change, seeded demo data updated if the feature needs it, empty/loading/error states designed, docs/api updated if endpoints changed, docs/STATE.md appended with one line.
```

---

## 11. Orchestration Runbook: the prompts you paste, phase by phase

Launch once (from the repo root): `claude --model claude-fable-5`. Keep this one session as the Orchestrator for the whole build; between sittings, `claude --continue` resumes it. Paste each phase prompt only after the previous gate is reported passed. Long prompts are intentional: subagents start with empty context, so briefs must be self-contained.

### Phase 0: Bootstrap (orchestrator solo, no subagents)

```
You are the CasaPro OS Build Orchestrator running on Claude Fable 5. You coordinate; subagents build. Read docs/PLAYBOOK.md fully now. It is the source of truth for this entire program.

Do the following yourself, in order:
1. Verify the toolchain: php -v (8.3+), composer -V, mysql --version (8+), node -v (20+), flutter --version. Report any gaps and stop if blocking.
2. Scaffold: create the Laravel app in place, install and configure: Inertia v2 + React + TypeScript + Vite, Tailwind mapped to the Section 1 tokens, Sanctum, spatie/laravel-permission (teams mode, team key estate_id), Pest, Laravel Pint. Create the app/Modules structure, ModuleServiceProvider loader, TenantContext + ResolveEstate middleware + BelongsToEstate trait exactly per Section 4, config/ai.php per Section 7, and the driver interfaces with fakes (PaymentDriver, PushDriver, MessageChannelDriver, VendingDriver, IdentityDriver).
3. Create mobile/ with flutter create (org com.casaproos), add the Section 9 F1 package set, and confirm flutter analyze runs clean on the shell.
4. Create /e2e with Playwright installed and a smoke spec hitting the app root.
5. Write CLAUDE.md from PLAYBOOK Section 10 verbatim. Create .claude/agents/ with the five definitions from Section 9 verbatim. Create docs/DECISIONS.md, docs/STATE.md, docs/DEPS.md, docs/qa/ISSUES.md, docs/qa/REQUESTS.md, docs/SEED_LOGINS.md as headed empty files.
6. Verify the AI integration facts in Sections 7 and 7B against https://docs.claude.com (Messages API, prompt caching including breakpoint limits and TTL options, Message Batches, token counting endpoint, vision image sizing guidance); record findings and any drift in docs/DECISIONS.md and pin the parameters in config/ai.php. Do not call the API.
7. Seed a minimal boot dataset: one estate (slug "harbor-point", type high_rise), one HQ admin, one estate admin, one manager, one security, three residents across two units, one stayer booking shell. Write logins to docs/SEED_LOGINS.md.
8. php artisan test and npm run build must pass. git init if needed, commit as "phase-0: platform bootstrap", and append a STATE.md line.
Gate to report: toolchain OK, app boots, tenancy middleware proven by a passing test, agents registered (verify with /agents), commit hash.
```

### Phase 1: Research wave (3 parallel ui-researcher subagents)

```
Spawn three ui-researcher subagents in parallel, in the background, with these assignments. Each must be given: its full brief below, plus instructions to read docs/PLAYBOOK.md Sections 1, 2, 3, 8 first, and to write its report to the named file. Do not let them write anywhere else.

R1 -> docs/research/R1_LUXURY_GLASS.md: How world-class products execute glassmorphism and premium dark UI without sacrificing readability or performance: exact blur/opacity/border/elevation systems, text-on-glass contrast strategies, gradient ambient backgrounds, performance traps (backdrop-filter cost, layer explosion) and their fixes on web and Flutter. Study the best luxury fintech, hospitality, and residential apps and extract patterns that fit Canopy and First Light. Deliver a concrete recommended glass spec (values, not vibes) and five banned anti-patterns.

R2 -> docs/research/R2_MOTION.md: A motion language for CasaPro OS: page transitions, modal/popup choreography, list entrances, success moments (payment, code mint, badge verify), skeletons vs spinners, spring vs tween choices with exact durations/easings, Framer Motion and flutter_animate implementation notes, reduced-motion strategy. Deliver a motion spec table the design-lead can implement directly, plus guidance on where restraint beats spectacle for a luxury brand.

R3 -> docs/research/R3_INDUSTRY_UX.md: UX truths of this industry: gate security screens used on cheap tablets in sunlight by non-technical guards; residents aged 22 to 75 including low-tech users; estate managers living in tables and reconciliations; diaspora owners wanting executive clarity; shortlet stayers who never installed the app before check-in; badge verification psychology (what makes a digital ID feel trustworthy at a gate); and B2B landing pages that convert estate excos and developers. Deliver per-surface UX requirements and the top 10 flow decisions with recommendations.

When all three reports land: write docs/research/SYNTHESIS.md yourself, resolving conflicts between reports into single decisions (record contested calls in DECISIONS.md), and extract the final Design Brief for the design-lead: ratified type pairing, glass spec, motion spec, per-surface requirements, landing page concept. Commit as "phase-1: research". Gate: three reports + synthesis exist and contain implementable specifics, not generalities.
```

### Phase 2: Contract freeze (orchestrator solo)

```
Using PLAYBOOK Sections 3, 5, 6 and the research synthesis:
1. Write the full API contract: docs/api/openapi.yaml covering every endpoint group in Section 6 for modules M0-M13, plus per-module tables in docs/api/{core,identity,access,badge,billing,utilities,ops,community,amenities,wifi,shortlet,deposits,tours,diaspora,ai}.md with request/response examples using the envelope rules. Include the SSE format for AI streaming and the stayer OTP auth flow.
2. Write docs/api/GLOBAL_TABLES.md (the closed list of non-tenant tables).
3. Spawn the security-architect subagent (foreground) with the Section 9 brief. When it returns: apply every required contract change from docs/qa/SECURITY_REVIEW_P2.md (log each in DECISIONS.md), and hold its per-module checklists for the build orders. The contract does not freeze with open S1/S2 security findings.
4. Write docs/BUILD_ORDERS/B1.md through B7.md: each file is a complete, self-contained work order for that builder: modules, exact feature checklist from Sections 3 and 7A, owned paths, endpoints they must expose (referencing the contract), screens they must ship, seed data they must add, their test expectations, and their merged security checklist from docs/qa/checklists/. B1's order embeds the Automation Core spec (7A). B7's order embeds the Design Brief from research. B6's order embeds Sections 7, 7A (vision automations), and 7B in full.
5. Install the dependency baseline yourself now (one pass): everything the build orders imply for backend and web. Commit as "phase-2: contracts frozen". Gate: openapi.yaml validates, SECURITY.md exists with its review resolved, all 7 build orders exist with security checklists embedded, migrate:fresh --seed green.
From this commit forward the API contract is frozen; changes only through docs/api/CHANGELOG.md entries you approve.
```

### Phase 3: Build wave (7 parallel builders)

```
Spawn B1..B6 as module-builder subagents and B7 as the design-lead subagent, all in parallel, in the background. Each agent's task message = the full text of its docs/BUILD_ORDERS/{id}.md plus: "Read CLAUDE.md, docs/SECURITY.md, and your build order completely before writing code. Your build order's security checklist is part of your definition of done. B7's design primitives may land after you start: build pages against the primitive names and props listed in the build order (B7 must publish resources/js/design/README.md with that exact inventory within its first hour), then reconcile."

Your job while they run: monitor for ownership violations, answer docs/qa/REQUESTS.md items promptly (you make the call, log it in DECISIONS.md), install anything that appears in docs/DEPS.md, and keep a running integration log in STATE.md. Spawn all seven; if your environment struggles with seven concurrent background agents, run B7 + B1 + B2 + B6 first, then B3 + B4 + B5, in that order, because later waves consume B7 primitives and B1 identity.

When a builder reports done: run its module tests yourself, then a full php artisan test + npm run build. When all seven are in: run migrate:fresh --seed, click through every surface via the seeded logins using your own judgment of the golden journeys in Section 12, fix integration seams yourself or dispatch a fresh module-builder with a narrow fix brief. Commit per merged builder ("phase-3: B2 billing"), then "phase-3: integration complete". Gate: full test suite green, all Section 3 M0-M9 checklists shipped, M10-M13 scaffolds demo-complete, styleguide page renders every primitive.
```

### Phase 4: Flutter wave (3 parallel flutter-builders)

```
Write docs/BUILD_ORDERS/F1.md, F2.md, F3.md from Section 9's assignments, the frozen contract, and Section 8's parity spec (F3's order includes the SSE consumption pattern for the concierge and the stayer OTP flow). Spawn F1 first; when F1 reports the foundation done (auth + tokens + api client + design system + navigation shell green under flutter analyze and its widget tests), spawn F2 and F3 in parallel with their orders plus: "Iterate build, integration-test on the emulator, fix, and re-run until green. Do not report done with any red."
While they run, keep serving the web app so their API calls hit real seeded data. When all three report: run flutter analyze, flutter test, and the full integration_test suite yourself on the emulator; drive the resident and stayer golden journeys by hand. Commit "phase-4: mobile complete". Gate: analyze clean, all mobile tests green, resident and stayer journeys work against the live local API.
```

### Phase 5: QA gauntlet (4 parallel qa-engineers, then fix loops)

```
Spawn Q1..Q4 as qa-engineer subagents in parallel with the Section 9 assignments and Section 12's golden journeys and gate bar; Q4 receives docs/SECURITY.md as its oracle and runs its pass 1 now. They file to docs/qa/ISSUES.md. If Q4 pass 1 surfaces S1/S2 findings whose remediation is ambiguous, re-engage the security-architect (foreground) to specify the fix; builders implement, Q4 runs pass 2 after the fix loops.
Then run fix loops until the bar is met: triage ISSUES.md; dispatch fixes to fresh module-builder / design-lead / flutter-builder subagents with narrow briefs quoting the issue ID, the failing test, and the owned paths; after each fix batch, have the reporting QA agent re-verify and flip issues to VERIFIED. Repeat: test, fix, test, fix. Do not argue an issue down; disprove it with a passing test or fix it.
Release bar: zero S1, zero S2, S3 only with your written waiver in DECISIONS.md; every suite green (Pest, Playwright, Flutter integration); tenant isolation at 100% endpoint coverage; Q4 pass 2 clean including the authz matrix, security headers, audit-chain tamper test, and prompt-injection suite; composer audit and npm audit with zero high/critical; Larastan max level and the secret scan clean; a11y checks passing; performance smoke within budget on the 5k-unit seed. Commit "phase-5: QA clear".
```

### Phase 6: Ship-ready polish (orchestrator + design-lead)

```
Final pass: spawn the design-lead for a polish sweep (spacing, motion timing, copy tone, empty states, landing page final read) with screenshots of every key screen attached to its brief where possible; you sweep the repo: remove dead code, ensure .env.example documents every key (ANTHROPIC_API_KEY, PAYSTACK_*, REVERB_*, all flags) with comments, write README.md (setup in 10 commands, seeded logins, feature flag map, how to plug the Claude API key and watch CasaPro Intelligence light up, iOS build note), and docs/RUNBOOK.md for production (queues, scheduler cron, webhook URLs, backups, the audit-table MySQL grants script, APP_KEY rotation procedure, and the NDPR launch checklist). Tag v0.1.0. Gate: a stranger with the README can run web + mobile and reach every feature in under 30 minutes.
```

---

## 12. QA Protocol: golden journeys and the bar

The 14 golden journeys (Q2 automates on web, Q3 on mobile where applicable; every one must pass end to end on seeded data):
1. HQ onboards a new estate white-labeled, invites its admin, admin completes setup wizard.
2. Admin creates building/units, invites a resident; resident registers, sees home, gets the badge; public badge verification page verifies; occupancy closes; badge dies; history remains.
3. Billing cycle generates invoices; resident pays (fake driver); reconciliation posts; receipt lands in-app + email; arrears view updates; AI dunning drafts appear for a seeded defaulter and a manager approves level 3.
4. Resident mints a visitor code (signature animation), guard verifies it at the Gate Station, gate log records; expired code rejects.
5. Resident raises a ticket with photo; triage classifies; facility resolves; resident rates; SLA report reflects it.
6. Resident books the pool (paid slot), pays, checks in by QR; double-booking is prevented.
7. Move-in completes and the Connectivity Card (WiFi SSID + QR + instructions) arrives in-app and by email; credential reveal is audited; rotation task appears when due.
8. Shortlet booking check-in auto-provisions stayer code + STAYER badge + WiFi card; checkout revokes all three; the estate's shortlet levy invoice hits the host unit.
9. Deposit lifecycle: collect, move-in photos, move-out photos, AI comparison report renders findings, manager confirms one deduction, refund issues, both sides see the statement.
10. Broadcast composed (AI-assist path stubbed off and on) reaches in-app + email for a segmented audience; a poll opens, votes are cast one-per-unit, results certify.
11. Diaspora owner logs in, sees the unit dashboard and the monthly Owner Report; USD toggle works.
12. SOS pressed on mobile: security console alerts in near-realtime (or 30s poll), incident logs, resolution closes the loop.
13. Automation Core: an estate admin edits a stock rule (invoice.overdue threshold), the event fires on seeded data, the approval-gated action lands in the Approvals inbox, approval executes it, and automation_runs shows the full audit trail.
14. Vision loop (with a test key or recorded fixtures): Meter Snap on a seeded meter photo creates a reading (low-confidence variant routes to review); Expense Snap drafts an approval-gated expense from a receipt image; both pass through ImagePipeline and appear in ai_usage_daily with cache metrics.
Plus the standing bars: tenant isolation 100%, RBAC matrix (every role vs every endpoint class), webhook forgery rejected, idempotency enforced on money, AI surfaces show the designed disabled state with no key and never leak cross-user data through tools (Q4 attempts prompt injection through the concierge), PromptAssembler ordering and cache-breakpoint placement asserted by fixture tests, batch-eligible jobs proven to route through BatchDispatcher, and ImagePipeline downscaling asserted on oversized inputs.

---

## 13. Environment Setup (you do this once, before Phase 0)

1. Install/verify: PHP 8.3+ with common extensions, Composer, MySQL 8 (running locally, create db `casapro`), Node 20+, Flutter SDK with an Android emulator configured. Windows: Laragon or Herd for Windows makes PHP+MySQL painless. iOS builds require a Mac with Xcode; without one, ship Android locally and use Codemagic or a Mac later for iOS, the Flutter code is identical.
2. Claude Code: `npm install -g @anthropic-ai/claude-code` (or update: `claude update`). Sign in. Confirm your plan has Fable 5 and Opus 4.8 access; if a model string is rejected at launch, run `/model` inside Claude Code to see your available names and use those (record the substitution in DECISIONS.md).
3. Repo: `mkdir casapro-os && cd casapro-os && git init`, save this file as `docs/PLAYBOOK.md`, commit.
4. Permissions: do NOT run with --dangerously-skip-permissions for a build that touches your whole machine. Instead pre-approve the safe commands in `.claude/settings.json` so agents never stall on prompts:
```json
{
  "permissions": {
    "allow": [
      "Bash(php artisan:*)", "Bash(composer:*)", "Bash(npm:*)", "Bash(npx:*)",
      "Bash(node:*)", "Bash(flutter:*)", "Bash(dart:*)", "Bash(git:*)",
      "Bash(mysql:*)", "Bash(vendor/bin/pest:*)", "Bash(vendor/bin/pint:*)",
      "Edit", "Write"
    ],
    "deny": ["Bash(rm -rf /*)", "Read(.env)", "Bash(curl:*)"]
  }
}
```
Adjust to taste; the deny on `.env` keeps future keys out of agent context. Background subagents auto-deny anything not pre-approved, which is exactly why this allowlist matters.
5. `.env` now: only local DB creds. `ANTHROPIC_API_KEY` and Paystack keys come later; the build must be green without them.

## 14. Operating Notes, Honestly

- **This is a multi-day program, not one prompt.** Expect several sittings and meaningful token spend; Opus 4.8 across 18 agent runs is the expensive-and-worth-it configuration. Phases 3 and 5 are the long ones. The STATE.md + git-commit-per-gate discipline exists so `claude --continue` (or a fresh session pointed at STATE.md) resumes cleanly with zero archaeology.
- **Parallelism has physics.** Subagents share your working tree; the ownership matrix is what prevents corruption, and the orchestrator serializing composer/npm/migrate is what prevents lockfile and schema races. If your machine chokes on 7 concurrent agents, use the staggered order in the Phase 3 prompt; correctness beats simultaneity.
- **The orchestrator is a manager, not a bystander.** The prompts deliberately make it verify tests itself, click journeys itself, and arbitrate REQUESTS.md. Fable's judgment between waves is where quality compounds.
- **Scope honesty:** M0-M9 ship to depth; M10-M13 ship as real, demo-complete scaffolds in this program and deepen in the next one. That is the difference between a luxury-grade v0.1 and a 60%-done everything.
- **Security posture is provable, not claimed.** The pitch line to an estate exco or a tower developer is not "we are secure"; it is the artifact set: SECURITY.md, the passing authz matrix, the audit hash chain, and the two-pass penetration report in docs/qa. Keep those current; they are sales collateral for the luxury segment.
- When the build is green: paste your Anthropic key into `.env`, run the seeded demo, and watch the concierge, dunning drafts, triage, vision automations, and inspection reports light up with zero code changes, with the HQ metering page showing cache hit rates and batch share as proof the token economy works. That moment is the pitch demo for your first estate exco.
