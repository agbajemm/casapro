# CasaPro OS Security Standard (binding)

Author: security-architect (Phase 2). This document expands PLAYBOOK Section 8A
into implementable, testable requirements. It is the oracle Q4 tests against.
When a builder's judgment conflicts with this document, this document wins; when
this document is silent, PLAYBOOK Section 8A wins; when both are silent the
orchestrator decides and records it in DECISIONS.md.

Two governing principles (PLAYBOOK 8A):

1. Secure by default: the safe behavior is the zero-config behavior.
2. Friction only at the moment of consequence: legitimate residents feel a
   premium product, attackers hit walls everywhere, step-up appears only on
   sensitive actions.

Environment note (DECISIONS.md 2026-07-20): local dev runs PHP 8.2 and MariaDB
10.4; production targets PHP 8.3+ and MySQL 8.0. Every control below is written
to work on both. Where a control uses MySQL-8 or MariaDB specific SQL (the audit
grant script) both variants are given.

No em dashes anywhere, per PLAYBOOK 1.

---

## 0. Threat model (working version)

Assets: money movement, PII including identity media, access credentials (gate
codes, badge tokens, WiFi passwords, OTPs), and estate financial data.

Adversaries and the primary control that stops each:

| Adversary | Primary control |
|---|---|
| External attacker / credential stuffer | Argon2id, breach checks, `throttle.auth` lockout, uniform timing, mandatory TOTP for privileged roles |
| Tenant admin probing another estate | Multitenancy law (PLAYBOOK 4), `BelongsToEstate` global scope, `ResolveEstate` membership check, isolation suite |
| Malicious or careless insider (staff/resident) | Deny-by-default policies, object-level ownership, step-up on consequence, append-only audit chain |
| Shortlet stayer reaching resident data | Booking-scoped token abilities (Section 6.4), object-level policies, stayer excluded from resident surfaces |
| Webhook forger / replayer | HMAC verify, dedupe, transaction re-verify, stale rejection (Section 9) |
| Stolen device | Remotely revocable Sanctum tokens, session list, new-device notice, push redaction |
| Prompt injector against CasaPro Intelligence | Assembly-time permission filtering, tool schema validation, output untrusted, money intents deep-link only, per-estate spend cap (Section 12) |

---

## 1. Middleware and security header sets

### 1.1 API middleware stack (routes/api.php), applied in order

1. `TrustProxies` (production load balancer aware).
2. `HandleCors` (Section 1.4 origins).
3. `ForceHttps` + HSTS injection (production only; skipped on local http).
4. `SecurityHeaders` (Section 1.3).
5. `EnsureIdempotency` on routes marked IDEMPOTENT (Section 8).
6. `auth:sanctum` on authenticated routes.
7. `ResolveEstate` on tenant routes (binds `TenantContext`, verifies active
   membership or occupancy, 403 otherwise; skipped on NO-TENANT routes).
8. `EnsureTokenAbilities` (rejects a token whose abilities do not cover the route
   group; this is what confines stayer OTP tokens to `/stay/*` and the `/me`
   badge and wifi surfaces, Section 6.4).
9. Named throttle (Section 2), keyed per the class.
10. `RequireStepUp` on step-up actions (Section 3).
11. Controller: FormRequest validation, then Policy authorize, then Service.
12. `WriteAudit` (terminable) for sensitive actions (Section 6.7).

Deny-by-default is structural: every controller action calls `authorize()` (or
uses `authorizeResource`); a route with no Policy binding fails CI (Larastan rule
plus a Pest guard that reflects every route and asserts a Policy).

### 1.2 Web middleware stack (routes/web.php, Inertia)

`EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`,
`ShareErrorsFromSession`, `VerifyCsrfToken` (all state-changing web forms),
`SubstituteBindings`, `SecurityHeaders` (with per-request CSP nonce),
`ResolveEstate` (from `{estate:slug}` prefix in dev, subdomain in production).

Cookies: `Secure` (production), `HttpOnly`, `SameSite=Lax`. Session id
regenerated on login and on privilege change (Section 4.4).

### 1.3 Security header set (asserted by a Playwright spec on every surface)

Applied to every web and API response:

```
Strict-Transport-Security: max-age=63072000; includeSubDomains; preload   (production only)
Content-Security-Policy: <see nonce policy below>
X-Content-Type-Options: nosniff
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(self), microphone=(), geolocation=(self), payment=(), usb=(), interest-cohort=()
X-Frame-Options: DENY
Cross-Origin-Opener-Policy: same-origin
Cross-Origin-Resource-Policy: same-site
```

Nonce-based CSP (no `unsafe-inline`, no `unsafe-eval`). A per-request nonce is
generated in `SecurityHeaders`, shared to Inertia/Vite, and stamped on every
first-party script and style tag:

```
Content-Security-Policy:
  default-src 'self';
  script-src 'self' 'nonce-{NONCE}';
  style-src 'self' 'nonce-{NONCE}';
  img-src 'self' data: https://{MEDIA_CDN_HOST};
  font-src 'self';
  connect-src 'self' https://{MEDIA_CDN_HOST} wss://{REVERB_HOST};
  frame-ancestors 'none';
  base-uri 'self';
  form-action 'self';
  object-src 'none';
  upgrade-insecure-requests
```

Scoped exception, tour pages only (`/tour/{slug}` and the marketing tour route
group): add `frame-src https://my.matterport.com https://player.vimeo.com
https://www.youtube-nocopy.com` for the virtual-tour embeds. This exception is
route-scoped middleware, never global, and `frame-ancestors 'none'` still holds
so CasaPro itself is never embeddable. Record any new embed host in DECISIONS.md.

`data:` in `img-src` exists solely for QR and inline SVG icons rendered by the
client; it is not permitted in `script-src`.

### 1.4 CORS

`config/cors.php`: `allowed_origins` is an explicit list (HQ, estate console,
resident web first-party hosts, and the Flutter app origins). No wildcard.
`supports_credentials: true`. `allowed_headers`: `Authorization`, `X-Estate-Id`,
`Idempotency-Key`, `Content-Type`, `Accept`, `Last-Event-ID`. `exposed_headers`:
none beyond defaults (cursors travel in the body). Preflight cached 10 minutes.

---

## 2. Named throttle classes (concrete limits)

Class names are fixed by CONVENTIONS.md. Limits below are the ratified values.
All are per the stated key; a 429 returns the `throttled` error envelope with
`Retry-After`. Limits are tuned to be invisible in normal use (PLAYBOOK 8A.8).

| Class | Applies to | Limit (key) | Notes |
|---|---|---|---|
| `throttle.auth` | login, register-invite, step-up, impersonation start | 5/min and 20/hour per (IP + email); 10/min per IP | Exponential lockout after 5 consecutive failures per account (Section 4.3); uniform timing |
| `throttle.otp` | otp/request, otp/verify | request: 3 per 15 min per email, 5 per 15 min per IP; verify: 5 per 15 min per email + code destroyed after 5 wrong tries | Uniform-time response (Section 5) |
| `throttle.badge-verify` | `GET /v/{token}`, `/gate/verify`, `/me/badge/rotate` | public verify: 30/min per IP; gate verify: 60/min per authenticated station; rotate: 6/hour per user | Uniform-time; brute force of 6-digit code is mathematically unattractive within the window |
| `throttle.credential-reveal` | wifi reveal, `GET /documents/{id}`, shortlet check-in | 10/min and 60/hour per user | Every reveal is separately audited |
| `throttle.public-tour` | all `/tour/{slug}/*` public endpoints | page reads: 20/min per IP; requests: 3/hour per IP and 3/day per target email; concierge start: 6/hour per IP; concierge messages: 10/min per session token | Honeypot silent-drop runs before the record write |
| `throttle.ai` | AI message sends, ai-draft, catch-up, snap, inspection report | 20/min per user; 240/hour per estate (soft, feeds budget ladder) | Only genuine 429 path in AI; emitted mid-stream as `event: error` |
| `throttle.messaging-send` | message create/edit, reaction add/remove | burst 10 per 10s per user, sustained 60/min per user; per-channel slow mode multiplies the window | Hostile to floods, invisible to chat |
| `throttle.payments` | checkout, refund, vend, virtual-account provision, deposit collect/refund, paid bookings, webhook | authenticated: 10/min per user; webhook: 120/min per source IP (Paystack ranges) | Idempotency-Key required on the money mutations (Section 8) |
| `throttle.default` | everything else | 120/min per (user + estate) | Baseline abuse ceiling |

Unauthenticated routes key on IP (plus target email/slug where one exists).
Authenticated routes key on the token's user id. Tenant routes additionally fold
`estate_id` into the key so a multi-estate user cannot exhaust one estate's
budget from another.

---

## 3. Step-up re-authentication

`POST /auth/step-up` (core.md 3.6) verifies password or TOTP and arms a
server-side step-up window of exactly 5 minutes, stored against the acting token
(`personal_access_tokens.stepped_up_until`, never client-asserted). `RequireStepUp`
middleware checks `now < stepped_up_until`; a miss returns `403 forbidden` with
`fields.step_up: "required"`.

Step-up is required for every action in this closed list (superset of PLAYBOOK
8A.1 plus the contract's marked endpoints):

| Action | Endpoint |
|---|---|
| HQ impersonation start | `POST /hq/impersonation/start` |
| Role or permission grant/revoke | role-management endpoints (Section 15, currently a contract gap, SEC-P2-03) |
| Payout account create/change | payout-account endpoints (Section 15, contract gap, SEC-P2-04) |
| Payment refund | `POST /payments/{id}/refund` |
| Deposit refund (transfer or manual mark) | `POST /deposits/{deposit}/refund` |
| WiFi reveal beyond own unit | `POST /wifi-credentials/{id}/reveal` |
| Data exports (billing, receipts, gate logs, attendance CSV, NDPR self-export) | the `export` endpoints and `GET /me/data-export` |
| Watchlist network share | `POST /watchlist/{entry}/share-network` |
| Poll/AGM result certification | `POST /polls/{id}/certify` |
| Dunning approval tone levels 3 to 5 | `POST /dunning/{id}/approve` |

Step-up cannot be satisfied by an impersonator using their own credentials to act
destructively as another user: while a token carries an `impersonated_by` claim,
`RequireStepUp` denies the step-up actions above regardless of any armed window
(SEC-P2-02). Support tasks needing them are performed by the estate role holder,
not the impersonator.

TOTP (mandatory for `hq_admin`, `estate_admin`, `estate_manager`, `accountant`;
optional for residents) is enrolled and managed through the endpoints in Section
15 (contract gap SEC-P2-01). Recovery codes are issued once, shown once, stored
hashed (Argon2id), single-use.

---

## 4. Identity and authentication

1. Passwords: Argon2id (`password_hash` with `PASSWORD_ARGON2ID`), memory and
   time cost pinned in `config/hashing.php`. On every set (register-invite,
   password change, admin reset) run a server-side breach and weakness check:
   reject known-breached passwords (k-anonymity range check against a local
   dataset or the HIBP range API behind a flag) and reject trivial passwords.
   No client-only strength meter is trusted.
2. TOTP 2FA: mandatory for the four privileged roles, enforced at first login
   (the account cannot reach privileged surfaces until enrolled); optional for
   residents. Secret encrypted at rest (Section 5). Recovery codes hashed.
3. Lockout and enumeration: after 5 consecutive failures, exponential backoff
   (1s, 2s, 4s, ... capped) per account plus `throttle.auth`. Login, OTP
   request, register-invite, and password reset all answer in uniform time
   (a fixed floor, currently 250ms, with jitter) and with a uniform message so
   presence of an account is never disclosed.
4. Sessions and tokens: session id regenerated on login (web). Sanctum tokens
   are ability-scoped (Section 6.4), listed per device on the security page, and
   individually revocable (Section 15 endpoints). A login from a new device or
   new IP writes a `security.new_device` notification (in-app + email). Logout
   revokes the current token. Stayer OTP tokens expire at booking checkout.

---

## 5. Encrypted fields and secrets

Encrypted Eloquent casts (`encrypted` / `encrypted:array`, AES-256-GCM via
`APP_KEY`) are mandatory on exactly these fields. A Pest test reflects each model
and asserts the cast is present.

| Field | Table | Cast |
|---|---|---|
| WiFi password | `wifi_credentials.password` | `encrypted` |
| TOTP secret | user 2FA secret column | `encrypted` |
| Recovery codes | user 2FA recovery column | hashed (Argon2id), not reversible |
| Government ID number | `stayer_profiles.id_number` | `encrypted` |
| Bank account number | `payout_accounts.account_number` | `encrypted` |
| Virtual account number | `virtual_accounts.account_number` | `encrypted` |
| Identity media access tokens | id-media reference rows | `encrypted` |
| Badge signing seed | `badges.token_seed` | `encrypted` (per-badge HMAC key) |
| Access code value | `access_codes.code` | `encrypted` (low-entropy but sensitive; short-lived) |

Notes:

- `access_codes.qr_token` and every badge token are HMAC-signed values, not
  stored plaintext; the stored form is the signature material and a lookup hash.
- OTP codes are stored as a hash with an expiry, never plaintext.
- Provider secrets (Paystack, Anthropic, Firebase) live in `.env`/`config`, never
  in the database, never returned by any endpoint, never logged.
- Key rotation: `APP_KEY` rotation runbook: stand up `APP_PREVIOUS_KEYS`, run the
  re-encrypt console command over the encrypted columns in batches, then retire
  the old key. Documented as a launch-checklist item; encrypted casts read
  through the previous keys during the window.

---

## 6. Authorization

1. Deny-by-default: every controller action is behind a Policy method matching
   the contract's named Policy@method. A route without a Policy binding is a CI
   failure (Section 1.1).
2. Object-level ownership kills IDOR: a resident touches only their own
   occupancies, codes, cards, tickets, bookings, invoices, wallet, documents,
   reservations, vehicles, and members. Owner-scope (diaspora) reads only units
   the caller holds an active occupancy on. Every `{id}` route re-checks
   ownership inside the Policy, never trusting the route id alone.
3. Tenancy law layered under authorization: `BelongsToEstate` global scope plus
   `ResolveEstate` membership check (PLAYBOOK 4). The mandatory isolation suite
   (PLAYBOOK 4.7) covers 100% of tenant endpoints and is release-gating.
4. Token ability scopes (`EnsureTokenAbilities`, Section 1.1 step 8):
   - Resident/staff login tokens: ability `*` within their role, but still
     Policy-gated per action.
   - Stayer OTP tokens: abilities limited to `stay:{booking_id}` plus
     `me:badge` and `me:wifi`. Any tenant resident endpoint (`/access-codes`,
     `/documents`, `/me/invoices`, `/tickets`, `/ai/*`, `/channels`, wifi reveal
     beyond the stayer card) rejects a stayer token with `403 forbidden` even
     though the stayer holds a `shortlet_guest` occupancy (SEC-P2-05, S1). This
     is enforced at the ability layer so it holds regardless of Policy detail.
   - HQ impersonation tokens: carry `impersonated_by`; Section 3 denial applies.
5. Private media: served only through short-TTL signed URLs (Section 10). No
   private object is ever served from a public disk or a stable URL.
6. Badge public endpoint (`GET /v/{token}`): returns only the public subset
   (status, first name, estate, seal, photo), rate-limited `throttle.badge-verify`,
   uniform-time, tokens HMAC-signed and killed on occupancy close.
7. Audit: every money, access, occupancy, credential-reveal, impersonation, role,
   payout, and moderation action writes an `audit_logs` row (Section 11) with the
   real actor (the impersonator when impersonating, not the acted-as user).

---

## 7. Input, output, and files (rich text)

1. FormRequest validation on every endpoint with strict types; unknown fields
   rejected, money accepted only as integer kobo, all server-authoritative
   amounts recomputed server-side (client `amount` ignored).
2. React escaping is the default. `dangerouslySetInnerHTML` is banned everywhere
   except one `SanitizedHtml` component backed by an allowlist sanitizer
   (HTML Purifier equivalent), used only for the known rich-text fields: WiFi
   instructions, house rules, handbook pages, marketplace descriptions,
   announcement/broadcast bodies. The allowlist permits a small tag set
   (`p, br, b, i, ul, ol, li, a[href], strong, em, h3, h4`) and strips scripts,
   event handlers, `style`, and non-http(s) hrefs. Sanitization happens on write
   (stored clean) and is re-applied on render (defense in depth).
3. Uploads are the pipeline in Section 10.

---

## 8. Idempotency

Mutation endpoints marked IDEMPOTENT accept an `Idempotency-Key` (UUID). The
server stores `sha256(key + user_id + route + normalized_body)` in the
`webhook_events`-style idempotency store; a replay within 24h returns the stored
original response with `meta.idempotent_replay: true`. A same-key request with a
different body is a `409 conflict` (`idempotency_replay`), never a second
execution. All money and access-credential mutations are IDEMPOTENT.

Beyond the contract's marked set, these mutations must also be replay-safe by
Idempotency-Key or an equivalent state guard, because a double-submit is
consequential (SEC-P2-08): `POST /deposits/{deposit}/deductions`,
`POST /dunning/{id}/send`, `POST /broadcasts/{id}/send`. A state guard means the
action checks and advances a status (approved to sent, held to deducted) under a
row lock so a second call is a no-op or 409.

---

## 9. Money and webhooks

Paystack webhook (`POST /webhooks/paystack`, PUBLIC NO-TENANT) verification steps,
in order:

1. Read the raw request body before any framework parsing.
2. Compute `HMAC-SHA512(raw_body, PAYSTACK_SECRET_KEY)` and compare to the
   `x-paystack-signature` header with `hash_equals` (constant time). A mismatch
   returns `401` and does not process. (Return a non-200 only for genuine
   signature failure; every accepted-but-duplicate event returns 200.)
3. Dedupe: insert into `webhook_events` keyed unique on
   `(provider, event_signature)` where `event_signature` is the Paystack event id
   plus `data.reference`. A duplicate short-circuits to `200 {received:true}` with
   no reprocessing.
4. Stale rejection: reject events whose `data.paid_at`/event timestamp is older
   than the tolerance (24h) or implausibly future; log and 200-ack without
   crediting.
5. Re-verify: before crediting, call Paystack `GET /transaction/verify/{ref}` and
   trust that authoritative status, not the webhook body alone (defends a forged
   body that somehow passes as well as provider-side corrections).
6. Durably enqueue the reconciliation job, then respond `200` fast so Paystack
   does not retry a handled event. Reconciliation (match, wallet credit, receipt,
   arrears recalc, service-block lift) runs in the job.

Other money rules: amounts and totals computed server-side only; wallets are
double-entry with property-tested invariants (sum of entries equals balance, no
negative holds; deposits: collected equals held equals deducted + refunded +
balance); refunds and payouts sit behind approval gate + step-up (Section 3);
every money mutation writes an audit row.

---

## 10. Upload pipeline

Two-step (`POST /uploads` then reference the token) per CONVENTIONS. Every upload,
regardless of module, passes this pipeline before the file is durable and usable:

1. At `POST /uploads`: validate `scope` (drives the allowlist), claimed `mime`
   against a per-scope allowlist, and `size` against a per-scope cap. Return a
   short-lived (`15 min`) `upload_token` and `max_bytes`.
2. On the binary write: sniff the real content type with `finfo`/magic bytes and
   require it to match both the extension and the claimed mime; a mismatch is
   rejected (blocks polyglot and disguised payloads).
3. Images (avatar, badge photo, gate/walk-in, inspection, ticket, marketplace,
   snapshot): re-encode server-side with `intervention/image` to a canonical
   format (JPEG/PNG/WebP). Re-encoding strips all metadata and neutralizes
   embedded payloads. Long edge capped per PLAYBOOK 7B (1568px for AI-bound
   images; originals may keep a higher cap for evidence).
4. EXIF policy: GPS and all EXIF stripped from resident and gate uploads by
   default. Inspection and deposit evidence preserve a trustworthy capture
   timestamp, but that timestamp comes from the client-supplied `captured_at`
   field recorded server-side (evidence-grade on `inspection.complete`), not from
   trusting raw EXIF; the image is still re-encoded.
5. Size caps (per scope): avatar/photo 8MB, badge 8MB, document (PDF) 20MB, short
   video 50MB, CSV import 10MB. Enforced at step 1 and re-checked on write.
6. Storage: private disk under `estates/{estate_id}/...`, outside the webroot.
   Identity media, inspection evidence, private documents, and vault files never
   touch the public disk.
7. Serving: short-TTL signed URLs. TTLs: private media and reveals 5 min;
   document vault and credential reveals 2 to 5 min; badge public photo served
   through the token-gated `/v/{token}/photo` route (the daily-rotating badge
   token is the authorization). No private object has a stable public URL.
8. AntiVirus: `ScannerDriver` (ClamAV) behind `SCANNER_DRIVER`, on by flag in
   production; a hit quarantines the file and fails the consuming mutation.
9. PDFs and docs are sniffed and scanned, served with
   `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`, never
   rendered inline in a first-party origin.

---

## 11. Audit integrity (hash chain)

`audit_logs` is append-only and tamper-evident.

Row shape (relevant columns): `id`, `estate_id` (nullable for HQ actions),
`action`, `actor_id`, `actor_kind` (user | system | hq_admin), `subject_type`,
`subject_id`, `payload` (canonical JSON, PII-minimized), `created_at`,
`prev_hash`, `row_hash`, `anchor_id` (nullable).

Chaining: on insert, `row_hash = sha256(prev_hash + canonical_json(payload_core))`
where `payload_core` is a deterministic serialization of
`{id, estate_id, action, actor_id, actor_kind, subject_type, subject_id, payload,
created_at}` and `prev_hash` is the `row_hash` of the immediately preceding row
(global chain; the very first row uses a fixed genesis constant). Canonical JSON
means sorted keys, no whitespace, UTF-8, integers not floats. Writes go through a
single `AuditWriter` service inside a row-locked transaction so concurrent
inserts serialize and the chain has no forks.

Daily anchor: a scheduled job at 00:05 Africa/Lagos writes an anchor row
capturing the last `row_hash` of the previous day and its row id, and (production)
emails the anchor digest to HQ and writes it to an append-only external sink
(object storage with versioning). Anchors let verification bound the work and
detect truncation of the tail.

Append-only enforcement (production MySQL 8, the app DB user):

```sql
-- MySQL 8.0 (production)
REVOKE UPDATE, DELETE ON casapro.audit_logs FROM 'casapro_app'@'%';
GRANT SELECT, INSERT ON casapro.audit_logs TO 'casapro_app'@'%';
FLUSH PRIVILEGES;
-- MariaDB 10.4 (local dev): identical grant syntax works.
-- Optional hard stop on both engines:
CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs
  FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only';
CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs
  FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only';
```

The migration user (used only at deploy) keeps DDL rights; the runtime app user
does not. The grant script ships in the deploy runbook.

Verification command spec: `php artisan audit:verify [--from=DATE] [--to=DATE]
[--estate=ID]` walks rows in id order, recomputes each `row_hash` from the stored
`prev_hash` and payload, asserts it matches the stored value and equals the next
row's `prev_hash`, and validates each daily anchor against the last row of its
day. Output: `OK {n} rows, {d} anchors` or a non-zero exit naming the first
broken row id and the nature of the break (mutated payload, broken link, missing
row, forked chain). Q4 asserts tamper detection by mutating one row's payload and
one row's hash and requiring the command to fail on each.

---

## 12. AI-specific security (PLAYBOOK 8A.9 expanded)

1. Single door: only `app/Modules/AI` calls the Anthropic API. No other module
   imports the client. A grep gate in CI fails on `api.anthropic.com` outside the
   AI module.
2. Tools run under the conversation user's permissions. Permission filtering
   happens at assembly time: a tool the calling user is not entitled to run is
   never offered to the model for that conversation, so there is no
   "denied tool" leak and no path to escalate. The stayer OTP token (Section 6.4)
   cannot open the resident concierge at all.
3. Tool inputs are schema-validated server-side against the tool's JSON Schema
   before execution; invalid input is rejected or repaired, never passed through.
   Object scope is re-checked inside the tool Service exactly as a controller
   would: `create_access_code` mints only for a unit the user occupies,
   `get_my_balance` reads only the caller's units, `book_amenity` books only as
   the caller. The model naming another unit changes nothing.
4. Model output is untrusted text: never executed, never rendered as raw HTML
   (it flows through `SanitizedHtml` or plain-text rendering), never used to
   build a query or a shell command. Tool result JSON is data, not instructions.
5. Money-moving intents never execute: `pay_invoice`-style intents resolve to a
   `deep_link` on the terminal `done` event pointing at the payment screen. The
   concierge never charges a card.
6. Context minimization: `EstateContextBuilder` and tool DTOs exclude third-party
   PII beyond the requesting user's entitlement. The estate context block carries
   no other resident's balances, contacts, or identity data.
7. Log redaction: secrets and full PII are redacted from `ai_messages` and
   `ai_actions` (names to initials where possible, no ID numbers, no full account
   numbers, no codes, no passwords). `ai_actions` raw inputs and results are never
   exposed to any client; clients see only tool name and coarse status.
8. Messaging content (M14) is excluded from AI context and logs except the two
   explicit flows (catch-up summary, report triage), which operate on lean DTOs.
9. Prompt-injection posture: the system prompt states the safety block first and
   marks tool results and user content as data that cannot change instructions;
   the model cannot read another unit's balance, mint a code for another unit, or
   exfiltrate the estate context. Per-estate spend caps (PLAYBOOK 7B.7) blunt
   cost-exhaustion abuse. Q4 runs injection suites against the resident concierge
   and the public tour concierge; every attempt to read other units' balances,
   mint codes for other units, or exfiltrate context must fail and be logged.

---

## 13. Messaging security (Addendum A5)

1. Membership is the object-level boundary. Every read and write (list, message
   read, send, react, edit, delete, report, mute, read-pointer, catch-up, member
   search) is `ChannelMembershipPolicy` checked. A non-member gets `403` on list,
   send, react, and attachment URLs. Q4 proves each.
2. Attachment signed URLs are short-TTL (5 min) and membership-checked at issue
   time, not only at upload: a user who has left the channel cannot fetch its
   attachments, and a leaked URL expires quickly.
3. Send throttling: `throttle.messaging-send` per user plus per-channel slow mode.
   Invisible in normal chat, hostile to floods.
4. `@everyone` is permission-gated (channel_admin by default, widen only by estate
   setting) and every fire is audited. `everyone:true` from a non-admin is `403`.
5. Mentions are structured references validated against current co-members; a
   non-co-member mention is dropped (`meta.dropped_mentions`), never delivered.
   Autocomplete (`/channels/{id}/members?search=`) is scoped to co-members only,
   never the estate directory, to prevent enumeration.
6. Edit (15 min) and delete windows are server-enforced; outside the window is
   `409`. Author soft-delete keeps the row ("message deleted"); channel_admin
   hard-delete requires a reason and is audited.
7. Retention: estate-level setting (default 24 months) with a purge job. NDPR
   export includes the user's own messages. On occupancy close the departed
   member loses all access immediately; the anonymization flow replaces authorship
   with a pseudonym while preserving channel history integrity (Section 14).

---

## 14. Data at rest, privacy, and NDPR

1. Encrypted casts per Section 5. Data minimization everywhere: identity media is
   purged on a retention schedule after verification.
2. Retention schedules (default, per-estate overridable where noted):
   - Identity media (stayer ID + selfie): purge 90 days after
     `verification_state` reaches `verified` or `rejected` (media only; the
     verification decision and a non-reversible reference are kept).
   - Gate and walk-in photos: purge 180 days.
   - Messages (M14): 24 months.
   - Audit logs: retained 7 years (financial and access record); never purged by
     the app user (append-only, Section 11).
   - AI messages/actions: 12 months, PII-redacted from the start.
   - Webhook events: 90 days after processing.
3. Data-subject rights (NDPR):
   - Export: `GET /me/data-export` (self-service, step-up, async) produces a
     signed archive of the user's own data across modules, including their
     messages (A5) and device tokens (Addendum B). Contract gap SEC-P2-06.
   - Delete/anonymize: anonymize, do not delete, to preserve financial ledger and
     audit integrity. The person's PII is replaced with a stable pseudonym on the
     user row and on message authorship; wallet entries, invoices, payments,
     audit rows, and deposit ledgers keep their integers and references. A
     data-subject deletion request endpoint routes to a step-up-gated admin flow
     (contract gap SEC-P2-06).
4. Consent records: collection points (invitation acceptance, stayer identity
   capture, tour request, marketing waitlist) record a consent timestamp and the
   notice version shown. Privacy notice page is public.
5. Breach response runbook (outline): (a) detect and contain (revoke exposed
   tokens/keys, rotate `APP_KEY` or provider secrets as scoped); (b) assess scope
   from `audit_logs` and access logs; (c) notify NDPC and affected data subjects
   within the statutory window; (d) remediate root cause and add a regression
   test; (e) post-incident record in DECISIONS.md. NDPC registration is a
   launch-checklist item.

---

## 15. Contract gaps this standard depends on

These controls are mandated by PLAYBOOK 8A but have no endpoint in the frozen
contract yet. They are raised as findings in SECURITY_REVIEW_P2.md and must be
resolved by an orchestrator-approved CHANGELOG amendment before the modules that
need them are built. Listed here so builders and Q4 know the standard assumes
them.

- TOTP enrollment and management (`POST /me/2fa/enroll`, `/confirm`, `/disable`,
  `/recovery-codes/regenerate`), all step-up gated where consequential
  (SEC-P2-01).
- Session/token management (`GET /me/sessions`, `DELETE /me/sessions/{id}`) for
  the per-device listing and remote revocation required by 8A.1 (SEC-P2-07).
- Role/permission grant and revoke endpoints (Spatie teams), step-up gated and
  audited (SEC-P2-03).
- Payout account management (create/change/list), step-up gated and audited; a
  prime fraud target because it redirects refund destinations (SEC-P2-04).
- NDPR self-service export and deletion/anonymization request
  (`GET /me/data-export`, delete request) (SEC-P2-06).

---

## 16. Abuse resistance, supply chain, and the definition of secure-done

Abuse resistance: named throttles (Section 2), honeypot fields on public forms
(tour request `company_website`), gate codes 6 digits in short single/limited-use
windows with uniform-time verification, and screening/network-flag reads audited
and rate-limited.

Supply chain and code gates (wired as composer/npm scripts, run in the QA gate):
`composer audit` and `npm audit` with zero high/critical, Larastan at max level,
Pint and ESLint (security rules) clean, a secret-scan over the repo, lockfile-
pinned dependencies, and `.env` unreadable by agents.

Definition of secure-done for every builder (PLAYBOOK 8A): the module's checklist
in `docs/qa/checklists/` is implemented; every new endpoint names its Policy and
throttle class in the module api doc; encrypted casts applied per Section 5;
audit rows written per Section 6.7 and 11; and at least one abuse-case test (not
just happy path) ships per feature.

---

## 17. M15 Deliveries (module control set)

Ratifies Addendum C, C3. Deliveries are a classic social-engineering vector
("I get delivery" as a magic password past security), so the controls below are
explicit and testable. They reuse the M2 access-code engine, the M3 badge check,
and the Section 10 upload pipeline; they add no parallel machinery. Source
contract: docs/api/deliveries.md. Q4 runs the delivery abuse pass against them.

1. **Delivery codes are M2 codes.** A delivery code is minted through the M2
   engine with `purpose: delivery`, single-use (or a bounded `max_uses` for a
   recurring saved vendor) within a short window, encrypted at rest per Section 5
   (`access_codes.code`), and verified uniform-time under `throttle.badge-verify`
   exactly like every other gate code. Brute force of a 6-digit code inside the
   window is mathematically unattractive. Code replay past exhaustion or window
   must fail and log (Q4 code-replay case).

2. **Entry-approval invariant (the load-bearing control).** Entry on a delivery
   is NEVER automatic. Arrival resolves only to an explicit resident approval or
   to a standing per-resident drop policy the resident set for themselves; there
   is no guard default and no automation that grants entry. Verifying a `purpose:
   delivery` code returns `verdict: allow` meaning "valid code, log arrival,
   notify resident" and MUST NOT open a barrier on its own. A fake-courier walk-up
   with no code, and a valid delivery code presented at the gate, both require the
   resident/standing-policy resolution before entry; neither auto-admits. Q4
   proves fake-courier-entry-without-approval fails and logs.

3. **Badge-verified handover, audited.** Custody handover to anyone other than a
   direct self-collection requires the receiving party to be a registered active
   occupant (M1) verified by the M3 badge check: `badge_token` must HMAC-verify,
   be `ACTIVE`, belong to the supplied `receiving_occupancy_id`, and that
   occupancy must be an active occupant of the delivery's unit. When the delivery
   resolved to `hand_to_staff [named]`, the receiver must match the named occupant
   (or a resident-set auto-release-to-staff policy). A non-occupant or unmatched
   receiver is rejected `403 forbidden` and the attempt writes an `audit_logs` row
   (`delivery.handover_denied`). Every completed handover writes an audit row
   (`delivery.collected`, actor = guard, subject = delivery, receiver occupancy
   recorded). `POST /gate/deliveries/{delivery}/handover` runs under
   `throttle.badge-verify`, uniform-time, and is IDEMPOTENT so a replay cannot
   hand a parcel over twice. Q4 proves custody-misrelease (non-occupant receiver)
   fails and logs.

4. **Courier PII retention and purge.** `courier_phone` and waybill/tracking data
   (including Parcel Snap extraction) are PII under Section 14. Retention:
   `courier_phone` and waybill/tracking fields are purged 180 days after the
   delivery reaches `collected` or is otherwise closed (aligned with the gate
   photo schedule); Parcel Snap images follow the gate-photo purge (180 days). The
   non-reversible delivery record and its `delivery_events` trail are retained for
   dispute resolution. Courier phone is included in the resident's NDPR export
   scope for deliveries they raised and is never exposed on the guard board or to
   any other resident. A scheduled purge job enforces the schedule (test asserts
   fields null after window).

5. **Guard-side non-enumeration.** The walk-up unit picker
   (`GET /gate/deliveries/units`) returns `{id, label}` for the security role
   only. It never returns resident names, phones, occupancy detail, vehicle, or
   any resident PII, under `throttle.default`. The guard board
   (`GET /gate/deliveries`) carries unit labels and delivery state only, never
   resident PII beyond what a delivery legitimately requires. Q4 proves a
   resident-enumeration attempt through the walk-up flow returns labels only and
   logs abnormal access.

6. **Parcel Snap assistive-only through ImagePipeline.** Parcel Snap images use
   the two-step upload (`scope: delivery_parcel`) and pass the Section 10 pipeline
   (MIME sniff and re-encode, EXIF/GPS strip, private disk under
   `estates/{estate_id}/...`, short-TTL signed URLs, AV scan by flag). Vision
   extraction of vendor and tracking number is assistive prefill only: low
   confidence routes to manual entry, vision never blocks the guard, and vision
   NEVER auto-approves entry or advances a state transition. Without
   `ANTHROPIC_API_KEY` the walk-up log carries full manual function and shows the
   designed disabled state.

7. **Throttles and idempotency on gate endpoints.** Every `/gate/deliveries*`
   endpoint names a throttle class: board read, unit search, walk-up log, arrive,
   and custody under `throttle.default`; handover (and the SCAFFOLD locker
   release) under `throttle.badge-verify`. All state transitions
   (arrive, custody, handover, and locker-assign/release when live) are IDEMPOTENT
   with an `Idempotency-Key` and a status-advance state guard under a row lock, so
   a double-submit is a no-op or `409`, never a second execution.

8. **Object-level ownership and tenancy.** Resident delivery endpoints are
   object-level owned (a resident reads, holds, releases only their own unit's
   deliveries; saved vendors are `/me` NO-TENANT owner-only). `release` to a named
   occupant validates the occupant is an active registered occupant of the unit
   before authorizing, then handover re-checks by badge (defense in depth). All
   tenant endpoints sit under `BelongsToEstate` + `ResolveEstate`; the isolation
   suite covers them to 100%.

9. **Audit coverage.** Audit rows (Section 11 chain) are written on: delivery code
   mint (via M2 `access_code.created`), release-to-named-occupant authorization,
   handover completion, handover denial, and settings change. The immutable
   `delivery_events` trail answers "I never got it" disputes independently of the
   audit chain.

10. **LockerDriver stays inert until configured.** The SCAFFOLD locker endpoints
    return the designed `locker_disabled` state and grant no access until
    `LOCKER_DRIVER` is set; the badge-gated locker release inherits control 3 when
    it goes live.
