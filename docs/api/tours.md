# API Contract: Tours and Leasing (M13)

Owner: B5. Read docs/api/CONVENTIONS.md first. Paths relative to `/api/v1`.
Money is integer kobo. No em dashes anywhere.

## 1. Scope summary

A public, opt-in estate tour page per estate: gallery, amenities, and the units a
manager has marked available. Prospects submit a tour request (public form with a
honeypot and aggressive throttle), a manager schedules a slot, and on confirmation
the platform issues an auto gate pre-clearance code for the visit. Virtual tour
embeds (360 links, video) render inline. Managers work an inquiry inbox. An AI
tour concierge answers strictly from the estate's own tour facts over SSE, refuses
price negotiation, captures leads, and degrades to a static contact card when no
AI key is present.

The public surface is NO-TENANT in the header sense (no `X-Estate-Id`): the estate
is resolved from the page slug in the path, and only estates with the tour page
opted in resolve at all. Cross-references: gate pre-clearance code
(docs/api/access.md, `access_codes` purpose `tour`), available units
(docs/api/identity.md), AI surface contract (docs/api/ai.md).

## 2. Endpoints

### Public (no auth, estate resolved from slug)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/tour/{estateSlug}` | PUBLIC NO-TENANT | TourPagePolicy@viewPublic | throttle.public-tour | Page data: gallery, amenities, available units, embeds; 404 if not opted in |
| GET | `/tour/{estateSlug}/units` | PUBLIC NO-TENANT | TourPagePolicy@viewPublic | throttle.public-tour | Available units only, public subset of fields |
| POST | `/tour/{estateSlug}/requests` | PUBLIC NO-TENANT | TourRequestPolicy@createPublic | throttle.public-tour | Tour request with honeypot; returns a reference, no PII echo |
| POST | `/tour/{estateSlug}/concierge` | PUBLIC NO-TENANT | TourConciergePolicy@start | throttle.public-tour | Starts a session-tokened AI concierge conversation; returns `session_token` |
| POST | `/tour/{estateSlug}/concierge/{conversation}/messages` | PUBLIC session-token | TourConciergePolicy@message | throttle.ai | SSE streamed reply; strictly tour facts; captures leads |

### Manager scope (tenant, Bearer)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/tours/page` | Bearer | TourPagePolicy@view | throttle.default | The estate's tour page config |
| PUT | `/tours/page` | Bearer | TourPagePolicy@update | throttle.default | Opt-in toggle, gallery, amenities blurb, embeds |
| POST | `/tours/units/{unit}/availability` | Bearer | TourPagePolicy@update | throttle.default | Mark a unit available/unavailable for tours |
| GET | `/tours/slots` | Bearer | TourSlotPolicy@viewAny | throttle.default | Schedulable slots `?from=&to=` |
| PUT | `/tours/slots` | Bearer | TourSlotPolicy@update | throttle.default | Define bookable slots (day, time, capacity) |
| GET | `/tours/requests` | Bearer | TourRequestPolicy@viewAny | throttle.default | Inquiry inbox; filter `?status=` |
| GET | `/tours/requests/{request}` | Bearer | TourRequestPolicy@view | throttle.default | Detail incl. captured lead + concierge transcript ref |
| POST | `/tours/requests/{request}/schedule` | Bearer | TourRequestPolicy@schedule | throttle.default | Assign a slot; issues gate pre-clearance code on confirm |
| POST | `/tours/requests/{request}/decline` | Bearer | TourRequestPolicy@decline | throttle.default | Body `{reason}` |

## 3. Request and response examples

### GET /tour/{estateSlug} (PUBLIC)

```json
{ "data": { "estate": { "slug": "marina-heights", "name": "Marina Heights",
    "type": "high_rise", "accent": "#C9A961" },
  "gallery": [ { "url": "https://.../signed/g1.jpg", "caption": "Lobby" } ],
  "amenities": ["Pool", "Gym", "24/7 power", "Concierge"],
  "available_units": [
    { "id": 412, "label": "C-1204", "bedrooms": 2, "floor": 12,
      "asking_rent_kobo": 4500000000, "asking_period": "annual" } ],
  "virtual_tours": [ { "kind": "matterport",
    "embed_url": "https://my.matterport.com/show/?m=xxxx" } ],
  "concierge_enabled": true } }
```

Public unit fields are a deliberate subset: no occupancy, no owner, no internal
notes. `asking_rent_kobo` is kobo. If the estate has not opted in, this endpoint
returns `404 not_found`.

### POST /tour/{estateSlug}/requests (PUBLIC, honeypot)

```json
{ "name": "Tunde Bello", "email": "tunde@example.com", "phone": "+2348021112222",
  "unit_id": 412, "preferred_dates": ["2026-08-10", "2026-08-11"],
  "message": "Looking to move in September.",
  "company_website": "" }
```

`company_website` is the honeypot: any non-empty value returns a `200` success
shell without creating a record (silent drop). Genuine response `201`:

```json
{ "data": { "reference": "TR-8842", "status": "new",
  "message": "Thanks, a manager will confirm a slot shortly." } }
```

No lead PII is echoed back and no enumerable id is returned, only an opaque
reference. Throttle is per-IP and per-target on `throttle.public-tour`.

### POST /tours/requests/{request}/schedule (Bearer)

```json
{ "slot_id": 77, "visit_date": "2026-08-10", "visit_window": "10:00-11:00" }
```

Response `200`:

```json
{ "data": { "request_id": 8842, "status": "scheduled",
  "visit_date": "2026-08-10", "visit_window": "10:00-11:00",
  "gate_preclearance": { "code": "702318", "qr_token": "g_tour_5a",
    "purpose": "tour", "window_start": "2026-08-10T09:45:00Z",
    "window_end": "2026-08-10T11:15:00Z", "max_uses": 1 } } }
```

The gate pre-clearance code is minted by Access (docs/api/access.md,
`access_codes` purpose `tour`, single-use, short window) and is emailed and
SMS-stubbed to the prospect. This module records the reference and fires the
event; it does not store the code plaintext.

### POST /tour/{estateSlug}/concierge (PUBLIC, session token)

Response `200`:

```json
{ "data": { "conversation_id": 6610, "session_token": "ts_9931aa",
  "surface": "tour", "status": "enabled",
  "greeting": "Hi, ask me anything about Marina Heights." } }
```

When AI is disabled, the degraded shape (per docs/api/ai.md, never an error),
`200`:

```json
{ "data": { "surface": "tour", "status": "disabled",
  "message": "Chat is offline. Contact the leasing team.",
  "contact": { "phone": "+2348090000000", "email": "lease@marina.example" } } }
```

### POST /tour/{estateSlug}/concierge/{conversation}/messages (SSE)

Request `{ "content": "Do you have a 3-bed for under 40 million a year?" }`.
Reply streams as `text/event-stream` using the exact CONVENTIONS.md SSE format:

```
event: delta
data: {"text": "We have 2-bed units available now. For 3-bed"}

event: tool
data: {"name": "get_available_units", "status": "running"}

event: tool
data: {"name": "get_available_units", "status": "done"}

event: delta
data: {"text": " availability, I can have the leasing team reach out."}

event: done
data: {"usage": {"input_tokens": 812, "output_tokens": 96}, "message_id": "am_5521"}
```

Concierge guardrails (PLAYBOOK 7, feature 9): answers strictly from the estate's
tour facts, refuses price negotiation (states asking figures, never bargains),
and captures a lead (name, contact, intent) into the inquiry inbox when the
visitor shows interest. The session token scopes the conversation to this public
tour and never touches tenant-authenticated data. `throttle.ai` on message sends.

## 4. Automation Core events registered

- `tour.page_published` / `tour.page_unpublished`
- `tour.request_created` (lead captured, source: form or concierge)
- `tour.request_scheduled` -> mints gate pre-clearance code (Access)
- `tour.request_declined`
- `tour.lead_captured` (concierge-sourced lead into the inbox)

## 5. Realtime events

- `estate.{estate_id}`: `tour.request_created` and `tour.lead_captured` for the
  manager inquiry inbox (poll fallback 30s). No realtime channel exists for the
  public/session-tokened side; the concierge streams over SSE only.

## 6. Security checklist

See docs/qa/checklists/tours.md. Load-bearing items: public endpoints throttled
on `throttle.public-tour` per-IP and per-target; honeypot silent-drops bots;
public unit payload is a strict allowlisted subset (no occupancy/owner/internal
data); tour requests return an opaque reference, never an enumerable id or echoed
PII; concierge session token is unprivileged and cannot reach tenant tools or
other estates; gate pre-clearance code is single-use, short-window, audited, and
never returned to the public caller in plaintext beyond the confirmed prospect
channel; AI degraded state is HTTP 200 with `status: disabled`, never an error;
prompt-injection suite (Q4) asserts the concierge cannot read balances, mint
codes, or exfiltrate context.
