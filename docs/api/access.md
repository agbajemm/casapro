# M2 Access and Security

Owner: B3. Module: `app/Modules/Access`. Paths relative to `/api/v1`. Tenant
endpoints require `X-Estate-Id` (CONVENTIONS.md, PLAYBOOK Section 4). The Gate
Station is a first-party console surface that calls these same endpoints.

## 1. Scope

M2 covers everything at the perimeter:

- Visitor invites with time-boxed 6-digit codes plus QR: single-use, multi-use,
  and recurring (nanny, driver, dispatch). Code creation is IDEMPOTENT.
- Gate verification (Gate Station): verify a code, return the full-screen
  verdict payload (visitor photo, name, unit, window).
- Plate lookup and walk-in logging.
- Gate logs list/filter/export.
- Vehicles CRUD.
- Watchlist per estate plus network flag screening (cross-estate, due-process
  notes), backed by the global `network_flags` table.
- Panic/SOS raise.
- Entry/exit reports.

Gate codes are 6 digits within short windows and single/limited use, which
makes brute force mathematically unattractive; verification responses are
uniform-time (PLAYBOOK 8A.8). No money in this module.

## 2. Endpoints

All tenant-scoped (`X-Estate-Id`) unless marked otherwise.

### 2.1 Visitor invites and access codes

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /access-codes | resident/member | AccessCodePolicy@create | throttle.default | Create a code. IDEMPOTENT. Single/multi/recurring. |
| GET | /access-codes | resident/member | AccessCodePolicy@viewAny | throttle.default | Caller's codes; admin sees estate-wide. |
| GET | /access-codes/{code} | owner/admin | AccessCodePolicy@view | throttle.default | Single, with QR token + uses. |
| POST | /access-codes/{code}/revoke | owner/admin | AccessCodePolicy@revoke | throttle.default | Voids remaining uses immediately. |
| POST | /visitors | resident/member | VisitorPolicy@create | throttle.default | Optional visitor profile (name, phone, photo) for a code. |

### 2.2 Gate Station operations (security role)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /gate/verify | security | GatePolicy@verify | throttle.badge-verify | Verify a 6-digit or QR token, returns verdict payload. |
| POST | /gate/plate-lookup | security | GatePolicy@lookup | throttle.default | Look up a plate against the registry + watchlist. |
| POST | /gate/walk-ins | security | GatePolicy@logWalkIn | throttle.default | Log an unscheduled visitor at the gate. |
| POST | /gate/logs/{log}/exit | security | GatePolicy@logExit | throttle.default | Stamp an exit against an open entry. |

### 2.3 Gate logs and reports

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /gate-logs | admin/manager/security | GateLogPolicy@viewAny | throttle.default | Filter `?direction`, `?unit_id`, `?from`, `?to`, `?verified_by`. |
| GET | /gate-logs/{log} | admin/manager/security | GateLogPolicy@view | throttle.default | Single entry (photo, verifier, code ref). |
| POST | /gate-logs/export | admin/manager | GateLogPolicy@export | throttle.default | Step-up required. Queues CSV, returns job handle. |
| GET | /reports/entry-exit | admin/manager | ReportPolicy@view | throttle.default | Aggregated entry/exit report. |

### 2.4 Vehicles

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /vehicles | member | VehiclePolicy@viewAny | throttle.default | Caller's vehicles; admin estate-wide. |
| POST | /vehicles | member | VehiclePolicy@create | throttle.default | plate, make, model, colour, occupancy_id. |
| GET | /vehicles/{vehicle} | owner/admin | VehiclePolicy@view | throttle.default | |
| PATCH | /vehicles/{vehicle} | owner/admin | VehiclePolicy@update | throttle.default | |
| DELETE | /vehicles/{vehicle} | owner/admin | VehiclePolicy@delete | throttle.default | Soft delete. |

### 2.5 Watchlist and network flags

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /watchlist | admin/manager/security | WatchlistPolicy@viewAny | throttle.default | Estate watchlist. |
| POST | /watchlist | admin/manager | WatchlistPolicy@create | throttle.default | Add entry (name/plate/phone, reason, due-process note). |
| DELETE | /watchlist/{entry} | admin/manager | WatchlistPolicy@delete | throttle.default | Remove local entry. |
| POST | /watchlist/{entry}/share-network | admin | NetworkFlagPolicy@share | throttle.default | Step-up. Promotes to a cross-estate `network_flags` record. |
| POST | /screening | admin/manager/security | ScreeningPolicy@run | throttle.credential-reveal | Audited. Screen a person/plate against local + network flags; returns the minimal flag subset plus note. |

### 2.6 Panic / SOS

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /sos | resident/member/security | SosPolicy@raise | throttle.default | Raise an SOS. Fires the alert tree. |

Note: M2 owns the gate-station panic tile and the resident SOS raise. The wider
incident log lives in M6 (Operations); both write to `sos_alerts` and share the
`sos.raised` event.

## 3. Request/response examples

### 3.1 POST /access-codes (recurring, IDEMPOTENT)

Request (`Idempotency-Key: 3d...`):

```json
{
  "type": "recurring",
  "purpose": "visitor",
  "visitor": { "name": "Emeka Driver", "phone": "+2348011112222", "photo_upload_token": "upl_9x..." },
  "schedule": { "days": ["mon","tue","wed","thu","fri"], "from": "07:00", "to": "19:00" },
  "starts_at": "2026-07-21T00:00:00Z",
  "ends_at": "2026-10-21T00:00:00Z",
  "max_uses": null
}
```

Response `201`:

```json
{
  "data": {
    "id": 55021,
    "code": "482913",
    "qr_token": "gate_7f3a…",
    "type": "recurring",
    "purpose": "visitor",
    "status": "active",
    "window": { "starts_at": "2026-07-21T00:00:00Z", "ends_at": "2026-10-21T00:00:00Z",
      "schedule": { "days": ["mon","tue","wed","thu","fri"], "from": "07:00", "to": "19:00" } },
    "uses": 0, "max_uses": null,
    "unit": { "id": 5031, "label": "B-1204" }
  },
  "meta": { "idempotent_replay": false }
}
```

A single-use code sets `type: "single"`, `max_uses: 1`; multi-use sets an
integer `max_uses`. A replay within 24h returns the original body with
`meta.idempotent_replay: true` (CONVENTIONS.md Idempotency).

### 3.2 POST /gate/verify (full-screen verdict)

Request:

```json
{ "input": "482913", "gate": "gate-1", "photo_upload_token": "upl_pl8..." }
```

`input` accepts the 6-digit code or the scanned `qr_token`. Response `200`,
verdict is `color + icon + word` never color alone (SYNTHESIS 2.5):

```json
{
  "data": {
    "verdict": "allow",
    "reason": "Valid code, within window",
    "visitor": { "name": "Emeka Driver", "photo_url": "https://.../signed" },
    "unit": { "id": 5031, "label": "B-1204", "block": "B", "floor": 12 },
    "host": { "name": "Ada Obi" },
    "window": { "valid_until": "2026-07-21T19:00:00Z" },
    "uses_remaining": null,
    "log_id": 88301
  }
}
```

Deny verdicts return `verdict: "deny"` with a reason (`expired`, `revoked`,
`exhausted`, `out_of_window`, `unknown`) and no visitor PII beyond what the code
carried. Verification is uniform-time and rate-limited by `throttle.badge-verify`.
If screening flags the visitor, the payload adds `flag: { level, note }` so the
guard can apply due process without an automatic barrier action.

### 3.3 POST /gate/plate-lookup

Request:

```json
{ "plate": "LAG-123-XY" }
```

Response `200`:

```json
{
  "data": {
    "match": "resident_vehicle",
    "vehicle": { "plate": "LAG-123-XY", "make": "Toyota", "model": "Prado", "colour": "black" },
    "unit": { "id": 5031, "label": "B-1204" },
    "owner": { "name": "Ada Obi" },
    "watchlist": null
  }
}
```

`match` is one of `resident_vehicle`, `known_visitor`, `unknown`, `watchlist`.
Plate Glance vision (PLAYBOOK 7A) may prefill `plate` but never opens a barrier
on vision alone; the guard confirms.

### 3.4 POST /gate/walk-ins

Request:

```json
{ "name": "Ngozi Sales Rep", "phone": "+2348033334444", "unit_id": 5031,
  "reason": "delivery", "photo_upload_token": "upl_wk1..." }
```

Response `201`:

```json
{
  "data": { "log_id": 88410, "direction": "in", "type": "walk_in",
    "unit": { "id": 5031, "label": "B-1204" }, "verified_by": { "id": 44, "name": "Guard J" },
    "created_at": "2026-07-20T14:10:00Z" }
}
```

### 3.5 GET /gate-logs

Response `200`:

```json
{
  "data": [
    { "id": 88301, "direction": "in", "type": "code", "verdict": "allow",
      "visitor_name": "Emeka Driver", "unit": { "id": 5031, "label": "B-1204" },
      "verified_by": { "id": 44, "name": "Guard J" }, "photo_url": "https://.../signed",
      "created_at": "2026-07-20T14:05:00Z", "exited_at": null }
  ],
  "meta": { "next_cursor": "…" }
}
```

`POST /gate-logs/export` (step-up) returns `{ "data": { "job_id": "exp_…", "status": "queued" } }`.

### 3.6 POST /watchlist/{entry}/share-network

Request (step-up armed):

```json
{ "due_process_note": "Damaged pool furniture, refused to pay. Photos on file, resident notified 2026-07-10.", "categories": ["property_damage"] }
```

Response `201`:

```json
{
  "data": { "network_flag_id": "nf_9a…", "scope": "network", "categories": ["property_damage"],
    "due_process_note": "…", "shared_by_estate": 42, "created_at": "2026-07-20T14:00:00Z" }
}
```

`network_flags` is global (GLOBAL_TABLES.md). Screening surfaces it as a flag
with the due-process note, never as an automatic block: the receiving estate
decides (PLAYBOOK 3 M2 network-effect).

Screening abuse controls (normative, SEC-P2-12): `POST /screening` and any
`network_flags` read are audited (every run writes an `audit_logs` row with the
actor and query subject) and run under `throttle.credential-reveal`, a tighter
limit than `throttle.default`, so a guard account cannot enumerate the network
watchlist or harvest due-process notes. The verdict returns the minimal flag
subset (categories, scope, and the single due-process note) and no additional
PII about the flagged individual.

### 3.7 POST /sos

Request:

```json
{ "kind": "panic", "lat": 6.4281, "lng": 3.4219, "note": "Intruder at Gate 2" }
```

Response `201`:

```json
{ "data": { "sos_id": 7701, "status": "raised", "raised_at": "2026-07-20T14:12:00Z" } }
```

## 4. Automation Core events registered

- `access_code.created` (payload: code_id, type, unit_id).
- `visitor.window_expired` (payload: code_id) auto-voids the code (stock
  automation, PLAYBOOK 7A).
- `gate.verified` (payload: log_id, verdict, unit_id) feeds the Anomaly
  Sentinel (odd-hour entries, code-reuse bursts).
- `gate.walk_in_logged` (payload: log_id, unit_id).
- `watchlist.network_shared` (payload: network_flag_id, estate_id).
- `sos.raised` (payload: sos_id, kind, unit_id, location) fires the alert tree:
  Gate Station flash, configured security phones, incident log (M6).

M2 also consumes `occupancy.closed` (M1): the revocation sweep voids the closed
occupant's active resident-owned codes.

## 5. Realtime events

Console channel `estate.{estate_id}`:

- `gate.log_created`: mirrors a gate-log row; live gate activity board.
- `sos.raised`: full-screen flash on the Gate Station and security console.

Personal channel `estate.{estate_id}.user.{user_id}`:

- `access_code.used`: notifies the host resident their code was verified (also
  lands in the notification center). Polling fallback: 30s.

## 6. Security checklist

See docs/SECURITY.md, `SECURITY_REVIEW_access.md`. Key items: gate codes 6-digit
short-window single/limited-use with `throttle.badge-verify` and uniform-time
responses; object-level ownership so a resident revokes only their own codes;
step-up on network-flag sharing and log export; screening and network-flag reads
audited and under `throttle.credential-reveal`, returning the minimal flag subset
plus note; verdict payloads leak no PII beyond the code's own visitor; vision
assists never auto-advance a barrier; audit-chain rows on code revoke, network
share, walk-in, screening, and SOS; EXIF GPS
stripped from gate/walk-in photos (inspection timestamps are a separate case).
