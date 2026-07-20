# M3 Verifiable Resident Badge

Owner: B3. Module: `app/Modules/Badge`. Authenticated paths relative to
`/api/v1`; the public verification page is absolute and NOT under `/api/v1`.

## 1. Scope

Every active occupant gets a digital badge: photo, name, unit, role, estate
seal, and a rotating signed token. M3 owns:

- `GET /me/badge`: the current badge with a rotating signed token, brightness
  and liveness metadata, and a freshness timestamp.
- A badge per active occupancy (a person with two active occupancies has two
  badges, one per occupancy).
- Public web verification `GET /v/{token}` (PUBLIC, NOT under `/api/v1`,
  rate-limited `throttle.badge-verify`) returning only the public subset.
- Badge revocation on occupancy close (server-side, event-driven).
- The offline caching contract (fields the client caches, staleness stamp
  rules per SYNTHESIS 2.4).

Tokens are HMAC-signed, rotate every 24h, and die instantly when an occupancy
closes (PLAYBOOK 3 M3, 8A.2). No money in this module.

## 2. Endpoints

### 2.1 Authenticated (NO-TENANT for `/me/badge`; the estate is resolved from the occupancy)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /me/badge | authenticated | BadgePolicy@viewOwn | throttle.default | Default/active badge for the caller. NO-TENANT. |
| GET | /me/badges | authenticated | BadgePolicy@viewOwn | throttle.default | One badge per active occupancy. NO-TENANT. |
| GET | /me/occupancies/{occupancy}/badge | authenticated | BadgePolicy@viewOwn | throttle.default | Badge for a specific active occupancy. NO-TENANT. |
| POST | /me/badge/rotate | authenticated | BadgePolicy@rotate | throttle.badge-verify | Optional client-forced token refresh (respects the 24h floor). |

`/me/badge*` are NO-TENANT: the badge belongs to the user via their occupancy,
so no `X-Estate-Id` is required and Flutter can render the badge without first
selecting an estate. Object-level ownership still applies (own occupancies
only).

### 2.2 Public verification (PUBLIC, NO-TENANT, absolute path)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /v/{token} | PUBLIC | none (token is the authorization) | throttle.badge-verify | Public verification page/JSON. Public subset only. Absolute, NOT under /api/v1. |
| GET | /v/{token}.json | PUBLIC | none | throttle.badge-verify | JSON variant for programmatic verifiers. |

## 3. Request/response examples

### 3.1 GET /me/badge

Response `200`:

```json
{
  "data": {
    "badge_id": 4402,
    "occupancy_id": 90210,
    "name": "Ada Obi",
    "first_name": "Ada",
    "photo_url": "https://.../signed",
    "role": "tenant",
    "unit": { "id": 5031, "label": "B-1204", "block": "B", "floor": 12 },
    "estate": { "id": 42, "name": "Eko Pearl Towers", "seal_url": "https://.../signed" },
    "status": "ACTIVE",
    "token": "bdg_7f3a2c…",
    "verify_url": "https://casaproos.com/v/bdg_7f3a2c…",
    "token_rotates_at": "2026-07-21T14:00:00Z",
    "issued_at": "2026-07-20T14:00:00Z",
    "freshness": { "generated_at": "2026-07-20T14:00:00Z", "ttl_seconds": 86400 },
    "display": { "brightness_boost": true, "liveness": true }
  },
  "meta": { "server_time": "2026-07-20T14:00:05Z" }
}
```

Field notes:

- `token`: the current HMAC-signed value encoded in the QR. It rotates at
  `token_rotates_at` (24h). The prior token is honored during a short overlap
  grace window server-side so a rotation mid-scan does not deny a valid badge.
- `freshness.generated_at`: the authoritative freshness stamp the client renders
  as "last valid as of". `ttl_seconds` bounds how long a cached badge may claim
  freshness.
- `display.liveness`: instructs the client to run the slow liveness shimmer loop
  (SYNTHESIS 1.2). It MUST be suppressed on a stale offline-cached badge:
  liveness must never imply freshness it cannot guarantee.
- `display.brightness_boost`: Flutter raises screen brightness on open.

### 3.2 GET /me/badges

Response `200` (one entry per active occupancy):

```json
{
  "data": [
    { "badge_id": 4402, "occupancy_id": 90210, "unit": { "label": "B-1204" }, "role": "tenant", "status": "ACTIVE", "token": "bdg_7f3a…" },
    { "badge_id": 4477, "occupancy_id": 90998, "unit": { "label": "A-0304" }, "role": "owner", "status": "ACTIVE", "token": "bdg_9d1b…" }
  ]
}
```

### 3.3 GET /v/{token} (public subset)

Rendered as an official verification page (photo-forward, gold seal, color-
flooded ACTIVE verdict). The `.json` variant response `200`:

```json
{
  "data": {
    "status": "ACTIVE",
    "first_name": "Ada",
    "photo_url": "https://casaproos.com/v/bdg_7f3a2c…/photo",
    "estate": "Eko Pearl Towers",
    "seal_url": "https://.../estate-seal",
    "verified_at": "2026-07-20T14:20:00Z"
  }
}
```

The public subset is deliberately minimal (PLAYBOOK 8A.2): first name only, no
surname, no unit, no role, no phone, no email. An invalid, expired, or revoked
token returns `404 not_found` with `{ "data": { "status": "INVALID" } }` and a
uniform-time response so a scanned screenshot of a closed occupancy reads as
clearly not ACTIVE. The public verify page runs the liveness shimmer as the
anti-screenshot trust signal (SYNTHESIS 1.2), and is rate-limited by
`throttle.badge-verify`.

### 3.4 POST /me/badge/rotate

Response `200`:

```json
{ "data": { "badge_id": 4402, "token": "bdg_new…", "token_rotates_at": "2026-07-21T14:20:00Z" } }
```

Rotation cannot be used to outrun the 24h floor for churn abuse; the endpoint is
throttled and returns the current token if called before the minimum interval.

## 4. Badge revocation on occupancy close (server-side)

Revocation is not a client action. When M1 fires `occupancy.closed`, M3:

1. Sets the badge `status` to `REVOKED` and clears its `token_seed` so every
   past token (including the current one and the overlap-grace token) fails HMAC
   verification immediately.
2. Any subsequent `GET /v/{token}` returns `status: "INVALID"` / `404`.
3. Writes an `audit_logs` row (`badge.revoked`, subject = badge, actor =
   "system", cause = occupancy_id).

There is no un-revoke: a new occupancy issues a new badge with a fresh seed.
This is the "die instantly when an occupancy closes" guarantee (PLAYBOOK 8A.2).

## 5. Offline caching contract

Per SYNTHESIS 2.4 (offline is a designed state, honestly stamped) and PLAYBOOK
8.Flutter parity (offline-first for badge):

- Cacheable fields the client persists: `badge_id`, `occupancy_id`, `name`,
  `first_name`, `photo_url` (and the fetched photo bytes), `role`, `unit`,
  `estate`, `status`, the last `token`, `token_rotates_at`, `issued_at`, and
  `freshness.generated_at`.
- Staleness stamp rules:
  - The client always shows a freshness stamp derived from
    `freshness.generated_at`, rendered as "last valid as of {local time}".
  - While `now < freshness.generated_at + ttl_seconds` the badge is presented as
    current; the liveness loop MAY run.
  - Once `now >= generated_at + ttl_seconds` the badge is STALE: the client
    still shows it (gate dead zones) but stamps it "last valid as of …", applies
    an amber staleness treatment, and MUST suppress the liveness shimmer (it
    must never imply freshness). The cached `token` may already have rotated
    server-side, so a stale badge can legitimately fail a live scan; the stamp
    sets guard expectation.
  - On any successful `GET /me/badge`, the client replaces the cache atomically
    and re-stamps freshness.
  - A cached badge whose occupancy the client later learns is closed
    (via `/me/occupancies` or a push) is purged locally; the server is always
    the revocation authority.

The client caches at most the last valid badge per active occupancy and never
caches the public verify response.

## 6. Automation Core events registered

- `badge.issued` (payload: badge_id, occupancy_id) on first badge creation for
  a new occupancy (triggered by `occupancy.created` and the move-in provisioning
  stack).
- `badge.rotated` (payload: badge_id) on the daily scheduled token rotation
  (the scheduler registry job, PLAYBOOK 7A) and on forced rotate.
- `badge.revoked` (payload: badge_id, occupancy_id) on occupancy close.

## 7. Realtime events

Personal channel `estate.{estate_id}.user.{user_id}`:

- `badge.rotated`: nudges the client to refetch so the on-screen QR stays live.
- `badge.revoked`: instructs the client to purge the cached badge.

When `realtime.enabled` is false, the client refreshes on app open and on a 30s
badge poll while the badge screen is visible (CONVENTIONS.md Realtime).

## 8. Security checklist

See docs/SECURITY.md, `SECURITY_REVIEW_badge.md`. Key items: tokens HMAC-signed
with a per-badge seed, rotated daily, killed on occupancy close; `GET /v/{token}`
returns only the public subset, is rate-limited by `throttle.badge-verify`, and
answers uniform-time; token forgery attempts must fail and are logged (Q4 badge
token forgery suite); photo URLs are short-TTL signed; the offline cache never
lets a stale badge claim liveness; audit-chain rows on revoke.
