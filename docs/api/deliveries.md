# M15 Deliveries and Parcel Management

Owner: B10. Module: `app/Modules/Deliveries`. Paths relative to `/api/v1` unless
written absolute. Tenant endpoints require `X-Estate-Id` (CONVENTIONS.md,
PLAYBOOK Section 4). The Gate Station calls the `/gate/*` endpoints as a
first-party console surface (the Gate shell stays B3-owned; B10 adds only the
delivery panel). No em dashes anywhere.

## 1. Scope

M15 is a shared, real-time delivery lifecycle across courier, guard, resident,
and manager. It reuses the M2 access-code engine (`purpose: delivery`), the M3
badge check on handover, the notification stack plus Addendum B push rail, the
Automation Core (7A), and the ImagePipeline (Section 10) for Parcel Snap. It
invents no parallel machinery.

Covered:

- Resident: expect a delivery (mints a short-lived `purpose: delivery` code to
  forward to the courier), live status, hold, release including release to a
  named household or domestic-staff occupant, saved recurring vendors.
- Guard (Gate Station): code-matched arrival, the walk-up log (no code) with an
  optional Parcel Snap upload token, custody, and badge-verified handover.
- Manager: live and historical board, custody-aging, per-vendor and peak-hour
  analytics, and the settings surface.
- Smart-locker hardware is interface-stubbed behind a `LockerDriver`. Its
  endpoints exist in the contract marked SCAFFOLD and return the designed
  disabled state until an estate installs hardware.

Delivery lifecycle status: `expected -> arrived -> in_custody -> out_for_handover
-> collected` (a walk-up starts at `arrived`; a held parcel goes `arrived ->
in_custody`; `released`/`out_for_handover` precede `collected`). No money in this
module.

### 1.1 Invariants (normative, C3)

- **Entry is never automatic.** No delivery event opens a barrier or grants entry
  on its own. Arrival always resolves to an explicit resident approval or to a
  standing per-resident drop policy the resident set for themselves. There is no
  guard default and no automation that approves entry. Parcel Snap vision is
  assistive only and never auto-approves. Critically, verifying a `purpose:
  delivery` code through the M2 gate verify yields a `verdict: allow` that means
  only "valid delivery code, log arrival, notify the resident"; it is NOT an entry
  grant and MUST NOT open a barrier. Entry still resolves to resident approval or
  the resident's own standing drop policy. A delivery code therefore cannot be
  used as a magic password past security.
- **Guard search returns unit labels only.** The walk-up unit picker
  (`GET /gate/deliveries/units`) returns `{id, label}` for the guard role only.
  It never returns resident names, phones, occupancy detail, or any resident PII,
  so the walk-up flow cannot enumerate residents.
- **Courier PII retention.** `courier_phone` and waybill/tracking data are PII
  under Section 14 retention and are purged on the delivery retention schedule
  (courier phone and waybill purged 180 days after `collected`/close, aligned
  with gate photo retention); the non-reversible delivery record and its event
  trail are kept.

## 2. Endpoints

All tenant-scoped (`X-Estate-Id`) unless a row is marked NO-TENANT. Every state
transition carries `Idempotency-Key` and is marked IDEMPOTENT.

### 2.1 Resident

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /deliveries | resident/member | DeliveryPolicy@viewAny | throttle.default | Caller's deliveries. Filter `?status`, `?kind`. Cursor-paginated. |
| GET | /deliveries/{delivery} | resident/member | DeliveryPolicy@view | throttle.default | Single delivery with its `delivery_events` trail. |
| POST | /deliveries | resident/member | DeliveryPolicy@create | throttle.default | Expect a delivery. Mints a `purpose: delivery` code. IDEMPOTENT (creates an access credential). |
| POST | /deliveries/{delivery}/hold | resident/member | DeliveryPolicy@hold | throttle.default | Resident asks the gate to hold at gate for later collection. |
| POST | /deliveries/{delivery}/release | resident/member | DeliveryPolicy@release | throttle.default | Resident authorizes release. Body carries the drop resolution incl. release to a named occupant (validated registered occupant). |
| GET | /me/saved-vendors | resident/member | SavedVendorPolicy@viewAny | throttle.default | NO-TENANT. Caller's recurring vendors. |
| POST | /me/saved-vendors | resident/member | SavedVendorPolicy@create | throttle.default | NO-TENANT. `{label, default_preference}`. |
| PATCH | /me/saved-vendors/{vendor} | resident/member | SavedVendorPolicy@update | throttle.default | NO-TENANT. Owner-only. |
| DELETE | /me/saved-vendors/{vendor} | resident/member | SavedVendorPolicy@delete | throttle.default | NO-TENANT. Owner-only. Soft delete. |

### 2.2 Guard (Gate Station, security role)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /gate/deliveries | security | GateDeliveryPolicy@viewAny | throttle.default | Live gate board. Filter `?status`, `?priority`. Delta polling via `?after_id`. |
| GET | /gate/deliveries/units | security | GateDeliveryPolicy@searchUnits | throttle.default | Walk-up unit picker. `?search=`. Returns `{id, label}` only, NEVER resident PII (non-enumeration invariant). |
| POST | /gate/deliveries | security | GateDeliveryPolicy@logWalkUp | throttle.default | Walk-up log (no code). Optional `parcel_snap_upload_token`. Pings the unit; entry is never automatic. |
| POST | /gate/deliveries/{delivery}/arrive | security | GateDeliveryPolicy@arrive | throttle.default | Code-matched arrival in one tap. IDEMPOTENT. |
| POST | /gate/deliveries/{delivery}/custody | security | GateDeliveryPolicy@custody | throttle.default | Record custody (shelf/pigeonhole label). IDEMPOTENT. |
| POST | /gate/deliveries/{delivery}/handover | security | GateDeliveryPolicy@handover | throttle.badge-verify | Handover. Body carries `receiving_occupancy_id` + `badge_token`; server runs the M3 badge check. IDEMPOTENT. |

### 2.3 Manager (console)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /console/deliveries | admin/manager | ConsoleDeliveryPolicy@viewAny | throttle.default | Delivery board (live + historical). Filter `?status`, `?unit_id`, `?from`, `?to`, `?vendor`, `?aging`. |
| GET | /console/deliveries/analytics | admin/manager | ConsoleDeliveryPolicy@analytics | throttle.default | Volume analytics: peak hours, per-vendor mix, custody-aging buckets. |
| GET | /console/deliveries/settings | admin/manager | DeliverySettingPolicy@view | throttle.default | Estate delivery settings. |
| PUT | /console/deliveries/settings | admin/manager | DeliverySettingPolicy@update | throttle.default | Edit: custody enabled, food-priority window, auto-release-to-staff policy, locker mode. |

### 2.4 LockerDriver (SCAFFOLD)

Interface-stubbed for estates that install smart-locker hardware later. Each
returns `data.status: "locker_disabled"` (HTTP 200, the designed disabled state)
until `LOCKER_DRIVER` is configured. Plugs in without a rebuild.

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /gate/deliveries/lockers | security | LockerPolicy@viewAny | throttle.default | SCAFFOLD. Bank/bay availability. |
| POST | /gate/deliveries/{delivery}/locker-assign | security | LockerPolicy@assign | throttle.default | SCAFFOLD. Assign a parcel to a locker. IDEMPOTENT. |
| POST | /gate/deliveries/lockers/{locker}/release | security | LockerPolicy@release | throttle.badge-verify | SCAFFOLD. Badge-gated locker open/release. IDEMPOTENT. |

### 2.5 Parcel Snap uploads

Parcel Snap uses the shared two-step upload (CONVENTIONS.md, SECURITY.md Section
10): `POST /uploads` with `scope: "delivery_parcel"` returns an `upload_token`
passed as `parcel_snap_upload_token` on the walk-up log. The image passes the
ImagePipeline (MIME sniff, re-encode, EXIF/GPS strip, private disk, signed URL).
Vision extraction of vendor and tracking number is assistive prefill only; low
confidence routes to manual entry and never blocks the guard or approves entry.

## 3. Request and response examples

### 3.1 POST /deliveries (expect a delivery, mints the code, IDEMPOTENT)

Request (`Idempotency-Key: 7c...`):

```json
{
  "unit_id": 5031,
  "vendor": "Chowdeck",
  "description": "Jollof and drinks",
  "kind": "expected",
  "courier_phone": "+2348055556666",
  "expected_window": { "from": "2026-07-21T17:00:00Z", "to": "2026-07-21T19:00:00Z" },
  "drop_preference": "call_me",
  "perishable": true,
  "saved_vendor_id": null
}
```

`drop_preference` is one of `leave_at_gate`, `call_me`, `hand_to_staff`. When
`hand_to_staff`, body carries `named_occupancy_id` (validated as an active
registered occupant of `unit_id`).

Response `201`:

```json
{
  "data": {
    "id": 90551,
    "status": "expected",
    "kind": "expected",
    "vendor": "Chowdeck",
    "description": "Jollof and drinks",
    "drop_preference": "call_me",
    "perishable": true,
    "unit": { "id": 5031, "label": "B-1204" },
    "access_code": {
      "id": 55190,
      "code": "704518",
      "qr_token": "gate_a1b2…",
      "purpose": "delivery",
      "type": "single",
      "max_uses": 1,
      "window": { "starts_at": "2026-07-21T16:30:00Z", "ends_at": "2026-07-21T19:30:00Z" }
    },
    "expected_window": { "from": "2026-07-21T17:00:00Z", "to": "2026-07-21T19:00:00Z" },
    "created_at": "2026-07-21T16:25:00Z"
  },
  "meta": { "idempotent_replay": false }
}
```

The code is minted through the M2 engine as a short-window single-use (or
limited-use for a recurring saved vendor) `purpose: delivery` code the resident
forwards to the courier by WhatsApp/SMS. A replay within 24h returns the original
body with `meta.idempotent_replay: true`.

### 3.2 POST /deliveries/{delivery}/release (release to named occupant)

Request:

```json
{ "resolution": "hand_to_staff", "named_occupancy_id": 90877 }
```

`resolution` is one of `let_up`, `hold_at_gate`, `hand_to_staff`. For
`hand_to_staff` the server validates `named_occupancy_id` is an active registered
occupant (M1) of the delivery's unit; a non-occupant is rejected `422
validation_failed` (`fields.named_occupancy_id: "not_a_registered_occupant"`) and
the attempt is audited. This authorizes handover to that occupant but does not
itself complete it: the actual handover still runs the M3 badge check (3.4).
Response `200` returns the updated delivery with `drop_preference` resolved.

### 3.3 POST /gate/deliveries (walk-up log with Parcel Snap)

Request:

```json
{
  "unit_id": 5031,
  "vendor": "GIG Logistics",
  "courier_name": "Musa",
  "courier_phone": "+2348077778888",
  "description": "Boxed parcel",
  "perishable": false,
  "parcel_snap_upload_token": "upl_snap_9f…"
}
```

Response `201`:

```json
{
  "data": {
    "id": 90560,
    "status": "arrived",
    "kind": "walkup",
    "vendor": "GIG Logistics",
    "unit": { "id": 5031, "label": "B-1204" },
    "logged_by": { "id": 44, "name": "Guard J" },
    "parcel_snap": { "status": "extracted", "vendor": "GIG Logistics", "tracking": "GIG-88213", "confidence": 0.91 },
    "arrived_at": "2026-07-21T17:05:00Z"
  },
  "meta": {}
}
```

The unit is resolved from the guard's `GET /gate/deliveries/units` picker, which
never exposed resident PII. Logging fires `delivery.arrived`, pinging the
resident to approve entry or request hold. Entry is never automatic. When Parcel
Snap confidence is low or vision is disabled, `parcel_snap.status` is
`manual`/`ai_disabled` and the guard types the fields; the log is never blocked.

### 3.4 POST /gate/deliveries/{delivery}/handover (badge-verified, IDEMPOTENT)

Request (`Idempotency-Key: 4a...`):

```json
{ "receiving_occupancy_id": 90210, "badge_token": "bdg_7f3a2c…", "proof_upload_token": "upl_proof_2c…" }
```

The server runs the M3 badge check on `badge_token`: it must HMAC-verify, be
`ACTIVE`, belong to `receiving_occupancy_id`, and that occupancy must be an active
registered occupant of the delivery's unit. When the delivery resolved to
`hand_to_staff [named]`, the receiving occupancy must match the named one (or a
resident/manager auto-release-to-staff policy). A receiver who is not a badge
verified registered occupant is rejected `403 forbidden` and the attempt is
audited. Runs under `throttle.badge-verify`, uniform-time.

Response `200`:

```json
{
  "data": {
    "id": 90560,
    "status": "collected",
    "received_by": { "occupancy_id": 90210, "name": "Ada Obi", "badge_verified": true },
    "proof_photo_url": "https://.../signed",
    "collected_at": "2026-07-21T18:40:00Z"
  },
  "meta": { "idempotent_replay": false }
}
```

A replay of the same key returns the original body with `meta.idempotent_replay:
true`; the parcel is never handed over twice.

### 3.5 GET /gate/deliveries (guard board)

```json
{
  "data": [
    { "id": 90560, "status": "arrived", "kind": "walkup", "vendor": "GIG Logistics",
      "unit": { "id": 5031, "label": "B-1204" }, "perishable": false,
      "custody_location": null, "arrived_at": "2026-07-21T17:05:00Z" },
    { "id": 90551, "status": "in_custody", "kind": "expected", "vendor": "Chowdeck",
      "unit": { "id": 5031, "label": "B-1204" }, "perishable": true,
      "custody_location": "Shelf C3", "arrived_at": "2026-07-21T17:02:00Z" }
  ],
  "meta": { "next_cursor": "…" }
}
```

The board carries unit labels and delivery state only. Perishable/food items sort
to the top and carry the priority accent so they are never left to spoil.

### 3.6 GET /console/deliveries/analytics

```json
{
  "data": {
    "window": "2026-07-14..2026-07-21",
    "total": 412,
    "peak_hours": [ { "hour": 18, "count": 71 }, { "hour": 12, "count": 58 } ],
    "by_vendor": [ { "vendor": "Chowdeck", "count": 96 }, { "vendor": "Jumia", "count": 61 } ],
    "custody_aging": { "under_24h": 12, "one_to_three_days": 4, "over_three_days": 1 }
  }
}
```

### 3.7 GET/PUT /console/deliveries/settings

```json
{
  "data": {
    "custody_enabled": true,
    "food_priority_window_minutes": 45,
    "auto_release_to_staff": { "enabled": false, "occupancy_ids": [] },
    "locker_mode": "disabled"
  }
}
```

`PUT` accepts the same shape and returns the merged object. `auto_release_to_staff`
is a per-resident standing policy surface (set by residents, never a guard
default); the manager toggle only enables the capability estate-wide.

## 4. Automation Core events registered

Dotted lowercase; each maps 1:1 to a PascalCase domain-bus class (CONVENTIONS.md).
Stock automations are on by default and degrade without an API key.

- `delivery.arrived` (payload: delivery_id, unit_id, kind, perishable). Notifies
  the resident on all opted rails. When `perishable: true` the notification joins
  the Addendum B urgent set (category `access`) and bypasses quiet hours.
- `delivery.in_custody` (payload: delivery_id, unit_id, custody_location).
  Reminds the resident, then re-reminds on a schedule until collected.
- `custody.aging` (payload: delivery_id, unit_id, aged_hours). Fires past the
  aging threshold; nudges manager and resident.
- `delivery.collected` (payload: delivery_id, unit_id, received_occupancy_id).
  Closes the delivery and records proof.

M15 consumes M1 `occupancy.closed`: a closed occupant is dropped from
`auto_release_to_staff` policies and can no longer be a handover receiver.

## 5. Realtime events

Console channel `estate.{estate_id}`:

- `delivery.board_updated`: mirrors a gate/console board row for the live board.

Personal channel `estate.{estate_id}.user.{user_id}`:

- `delivery.arrived`: resident live "package at the gate" prompt (approve / hold /
  release).
- `delivery.status_changed`: resident live status advance
  (`in_custody -> out_for_handover -> collected`).

When `realtime.enabled` is false, clients poll: 30s for resident delivery status
and notifications; 8s for the open Gate Station board (`?after_id=`). Offline
shows last known delivery states, clearly timestamped (F6).

## 6. Deep links (orchestrator to register in routes-registry.md)

M15 adds one deep-link key. It is NOT edited into routes-registry.md by this
contract author; the orchestrator registers it plus a CHANGELOG row (registry
SOURCE OF TRUTH is `PushTemplates`).

| Key | Params | Destination |
|---|---|---|
| access.delivery | delivery_id | Delivery detail (resident) / gate board context |

Params are ids only, never PII, per registry rules.

## 7. Security checklist

See docs/qa/checklists/deliveries.md and the M15 Deliveries section of
docs/SECURITY.md. Key items: delivery codes are short-window single/limited-use
M2 codes; entry is never automatic (approval or self-set resident policy only);
handover requires a badge-verified registered occupant and is audited; courier
phone and waybill are PII purged on schedule; the walk-up unit search returns unit
labels only (no resident enumeration); Parcel Snap is assistive-only through the
ImagePipeline and never auto-approves; gate endpoints are throttled and handover
runs under `throttle.badge-verify` uniform-time; every endpoint names its Policy
and throttle class here.
