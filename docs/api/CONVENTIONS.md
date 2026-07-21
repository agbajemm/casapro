# API Contract Conventions (normative)

Orchestrator-owned. Every per-module contract file in docs/api/ MUST follow
these rules exactly (PLAYBOOK Section 6). Builders implement against the
per-module files; Flutter agents treat them as law. Changes after the Phase 2
freeze happen only via docs/api/CHANGELOG.md entries approved by the
orchestrator.

## Base

- Prefix: `/api/v1`. All module endpoint paths in the per-module files are
  relative to this prefix unless written absolute.
- Auth: `Authorization: Bearer {sanctum token}` for mobile; Sanctum
  session/SPA for web callers. Public endpoints are explicitly marked PUBLIC.
- Tenancy: clients send `X-Estate-Id` on every tenant-scoped call. The server
  verifies active membership (403 otherwise) and binds TenantContext.
  Endpoints that are tenant-agnostic (the `/me` group, `/auth/*`) are marked
  NO-TENANT.
- Every endpoint row in a module file names: method, path, auth, Policy class,
  throttle class, and purpose. This is mandatory (SECURITY.md checklists key
  off it).

## Envelope

- Success: `{ "data": ..., "meta": { ... } }`. `meta` may be omitted when empty.
- Lists: cursor-paginated. `{ "data": [...], "meta": { "next_cursor": "...", "per_page": 25 } }`.
  Query params: `cursor`, `per_page` (max 100). Delta polling endpoints use
  `?after_id={id}` and return ascending order.
- Errors: `{ "error": { "code": "...", "message": "...", "fields": { ... } } }`
  with proper HTTP status. Canonical codes: `validation_failed` (422),
  `unauthenticated` (401), `forbidden` (403), `not_found` (404),
  `conflict` (409), `throttled` (429), `idempotency_replay` (409),
  `payment_failed` (402), `server_error` (500).
- Money is integer kobo everywhere. Field names end `_kobo` only where
  ambiguity is possible; canonical money fields (`amount`, `balance`,
  `rent_amount`) are documented as kobo in each module file.
- Timestamps: ISO-8601 UTC (`2026-07-20T14:00:00Z`). Clients localize
  (Africa/Lagos default). Phones E.164.

## Idempotency

Mutation endpoints that move money or create access credentials accept an
`Idempotency-Key` header (UUID). Replays within 24h return the original
response with `meta.idempotent_replay: true`. Each module file marks these
endpoints IDEMPOTENT.

## Auth endpoints (owned by Core, listed here as the canonical set)

- `POST /auth/register-invite` NO-TENANT PUBLIC: body `{token, name, password, phone?}`.
- `POST /auth/login` NO-TENANT PUBLIC: `{email, password, device_name}` returns `{data: {token, user}}`.
- `POST /auth/otp/request` NO-TENANT PUBLIC: `{email}` (stayer flow; single-use, 10 min expiry, aggressive throttle, uniform-time response).
- `POST /auth/otp/verify` NO-TENANT PUBLIC: `{email, code, device_name}` returns token.
- `POST /auth/logout` NO-TENANT: revokes current token.
- `GET /me`, `GET /me/estates`, `GET /me/occupancies` NO-TENANT.
- `POST /me/devices` NO-TENANT: `{fcm_token, platform, model, app_version}` (Addendum B lifecycle in push.md).
- `DELETE /me/devices/{id}` NO-TENANT.

### Stayer OTP token abilities (normative)

The token returned by `POST /auth/otp/verify` for a shortlet stayer is minted
with a restricted Sanctum ability set: `stay:{booking_id}`, `me:badge`, and
`me:wifi` only. An `EnsureTokenAbilities` middleware rejects any route a stayer
token is not scoped for with `403 forbidden`, independent of any Policy outcome
(SECURITY.md 6.4). The `/stay/*` endpoints additionally assert that the token's
`stay:{booking_id}` ability matches the booking id in the path. A stayer token
therefore 403s on `/documents`, `/access-codes`, `/me/invoices`, WiFi reveal,
and `/ai/*`. This is a hard middleware boundary that does not depend on
per-endpoint Policy detail. Full-resident and staff tokens (password login,
invitation completion) are unaffected and carry their normal ability set.

## SSE (AI streaming and any streamed endpoint)

Content-Type `text/event-stream`. Events:

```
event: delta
data: {"text": "..."}

event: tool
data: {"name": "...", "status": "running|done"}

event: done
data: {"usage": {"input_tokens": n, "output_tokens": n}, "message_id": "...", "deep_link": "route-key-or-null"}

event: error
data: {"code": "...", "message": "..."}
```

Clients reconnect with `Last-Event-ID` where supported; the server may replay
the final `done` for a finished stream. Flutter consumes via chunked HTTP;
web via fetch reader.

## Realtime (Reverb, flag realtime.enabled)

Private channels: `estate.{estate_id}` (console-wide),
`estate.{estate_id}.user.{user_id}` (personal),
`estate.{estate_id}.channel.{channel_id}` (M14). Event payloads mirror the
REST resource shapes. When realtime is disabled, clients poll: 30s for badge
counts and notifications, 8s for an open chat channel (`?after_id=`).

## Throttle classes (named; limits ratified in SECURITY.md)

`throttle.auth`, `throttle.otp`, `throttle.badge-verify`,
`throttle.credential-reveal`, `throttle.public-tour`, `throttle.ai`,
`throttle.messaging-send`, `throttle.payments`, `throttle.default`.

## AI-degraded responses (normative)

Any endpoint whose behavior depends on CasaPro Intelligence returns HTTP 200
with `data.status: "ai_disabled"` (plus a human message and, where one exists,
a `fallback` pointer) when no API key is configured or the budget cap engaged.
AI degradation is NEVER an error envelope: clients render the designed
"Connect CasaPro Intelligence" state. `429 throttled` remains the only genuine
error on AI sends. Degradation tiers and budget states are defined in ai.md
(`full`, `budget_warning`, `budget_capped`, `disabled`).

## Automation event naming (normative)

Contract files list Automation Core events in dotted lowercase
(`booking.confirmed`, `sos.raised`). Each maps 1:1 to a PascalCase event class
on the domain bus (`BookingConfirmed`, `SosRaised`) per PLAYBOOK 7A. The
dotted form is what `automation_rules` triggers reference.

## File uploads

Two-step: `POST /uploads` (scoped, returns `{upload_token}`) then reference
the token in the consuming mutation. Direct multipart is allowed only where a
module file says so. All uploads pass the SECURITY.md pipeline (MIME sniff,
re-encode, size caps, private disk, signed URLs).

## Module file template

Each docs/api/{module}.md contains: (1) scope summary, (2) endpoint table
(method, path, auth, policy, throttle, notes), (3) request/response examples
using the envelope for at least every non-trivial endpoint, (4) events
registered with the Automation Core, (5) realtime events if any, (6) the
module's security checklist reference.
