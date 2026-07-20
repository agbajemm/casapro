# API Contract: Shortlet Management (M10)

Owner: B5. Read docs/api/CONVENTIONS.md first (envelope, auth, tenancy,
idempotency, uploads, throttle classes). All paths are relative to `/api/v1`.
Money is integer kobo. No em dashes anywhere.

## 1. Scope summary

Per-unit shortlet operation: an owner opts a unit in, the estate approves it,
rates are set on a calendar, and bookings are created by the owner or a manager
(no public self-serve booking in this phase, only a direct-link shell a host can
send). On check-in the platform auto-provisions the stayer stack (time-boxed
gate code, STAYER badge, WiFi card, welcome pack) and the stayer receives it in
an app-free web session authenticated by the OTP flow. At checkout everything is
revoked, a turnover cleaning task is auto-created in Operations, and the estate
shortlet levy is billed per booked night to the host unit through Billing.

Stayer-scope endpoints live under `/stay/*` and authenticate via the email OTP
flow in CONVENTIONS.md (`POST /auth/otp/request` + `/verify`); the token is
scoped to the booking window and dies at checkout. Cross-references: identity
media pipeline (SECURITY.md uploads), levy billing (docs/api/billing.md),
turnover task (docs/api/ops.md), gate code + STAYER badge (docs/api/access.md),
WiFi card (docs/api/wifi.md).

## 2. Endpoints

### Owner and manager scope (tenant, Bearer)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/shortlet/listings` | Bearer | ShortletListingPolicy@viewAny | throttle.default | Manager sees all estate listings; owner sees own units only |
| POST | `/shortlet/listings` | Bearer | ShortletListingPolicy@create | throttle.default | Owner opt-in for a unit they own; starts `draft` |
| GET | `/shortlet/listings/{listing}` | Bearer | ShortletListingPolicy@view | throttle.default | |
| PATCH | `/shortlet/listings/{listing}` | Bearer | ShortletListingPolicy@update | throttle.default | Title, description, house rules, base rate; editable in `draft`/`approved` |
| POST | `/shortlet/listings/{listing}/submit` | Bearer | ShortletListingPolicy@submit | throttle.default | Owner submits for estate approval, moves to `pending_approval` |
| POST | `/shortlet/listings/{listing}/approve` | Bearer | ShortletListingPolicy@moderate | throttle.default | Manager only; moves to `approved` |
| POST | `/shortlet/listings/{listing}/reject` | Bearer | ShortletListingPolicy@moderate | throttle.default | Manager only; body `{reason}`; moves to `rejected` |
| GET | `/shortlet/listings/{listing}/rates` | Bearer | RateCalendarPolicy@view | throttle.default | Rate calendar for a date range `?from=&to=` |
| PUT | `/shortlet/listings/{listing}/rates` | Bearer | RateCalendarPolicy@update | throttle.default | Bulk set nightly rate + availability for a date range |
| GET | `/shortlet/bookings` | Bearer | BookingPolicy@viewAny | throttle.default | Filter `?listing=&status=&from=&to=` |
| POST | `/shortlet/bookings` | Bearer, IDEMPOTENT | BookingPolicy@create | throttle.default | Owner/manager create; returns a direct-link shell token for the stayer |
| GET | `/shortlet/bookings/{booking}` | Bearer | BookingPolicy@view | throttle.default | |
| POST | `/shortlet/bookings/{booking}/check-in` | Bearer, IDEMPOTENT | BookingPolicy@checkIn | throttle.credential-reveal | Provisions gate code + STAYER badge + WiFi card + welcome pack |
| POST | `/shortlet/bookings/{booking}/checkout` | Bearer, IDEMPOTENT | BookingPolicy@checkout | throttle.default | Revocation sweep; auto-creates turnover task; closes occupancy |
| POST | `/shortlet/bookings/{booking}/cancel` | Bearer | BookingPolicy@cancel | throttle.default | Before check-in only; body `{reason}` |
| GET | `/shortlet/bookings/{booking}/identity` | Bearer | StayerProfilePolicy@view | throttle.default | Manager/owner review of captured ID + `verification_state` |
| POST | `/shortlet/bookings/{booking}/verify` | Bearer | StayerProfilePolicy@verify | throttle.default | Manager overrides `verification_state` (manual authority over IdentityDriver) |

### Stayer scope (`/stay/*`, OTP token, booking-window scoped)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/stay/{booking}` | OTP Bearer | StaySessionPolicy@view | throttle.default | The stayer session view; welcome pack payload once checked in |
| POST | `/stay/{booking}/identity` | OTP Bearer | StaySessionPolicy@submitIdentity | throttle.default | ID photo + selfie via `upload_token`s; sets `verification_state=pending` |
| GET | `/stay/{booking}/house-rules` | OTP Bearer | StaySessionPolicy@view | throttle.default | Rendered digital house rules |
| POST | `/stay/{booking}/house-rules/accept` | OTP Bearer | StaySessionPolicy@acceptRules | throttle.default | Records `house_rule_acceptances` row with signature + timestamp |

Notes: the direct-link shell is a signed URL the host shares. Opening it starts
the OTP flow against the booking's stayer email, then binds the returned token to
this booking only. The stayer can never enumerate other bookings or estate data.

Stayer token ability scoping (normative, SEC boundary): the OTP token returned by
`POST /auth/otp/verify` for a stayer is minted with a restricted Sanctum ability
set of `stay:{booking_id}`, `me:badge`, and `me:wifi` only (CONVENTIONS.md auth
section). An `EnsureTokenAbilities` middleware rejects any route the token is not
scoped for with `403 forbidden`, independent of Policy detail (SECURITY.md 6.4),
so a stayer token 403s on `/documents`, `/access-codes`, `/me/invoices`, WiFi
reveal, and `/ai/*` even though the stayer holds a real `shortlet_guest`
occupancy that would otherwise resolve tenant context. Each `/stay/{booking}`
route additionally asserts that the token's `stay:{booking_id}` ability matches
the booking id in the path; a mismatch is `403 forbidden`. The `me:badge` and
`me:wifi` abilities are limited to the stayer's own STAYER badge and the booking
WiFi card and never reach resident or unit-owner credentials.

## 3. Request and response examples

### POST /shortlet/listings

```json
{ "unit_id": 412, "title": "2-bed serviced apartment, Block C",
  "description": "Furnished, ocean-facing, self-check-in.",
  "base_rate_kobo": 8500000, "min_nights": 2,
  "house_rules": "No parties. No smoking indoors. Quiet hours 22:00 to 07:00." }
```

Response `201`:

```json
{ "data": { "id": 77, "unit_id": 412, "status": "draft",
  "base_rate_kobo": 8500000, "min_nights": 2,
  "approval_state": "draft", "created_at": "2026-07-20T10:00:00Z" } }
```

### PUT /shortlet/listings/{listing}/rates

```json
{ "from": "2026-08-01", "to": "2026-08-31",
  "nightly_rate_kobo": 9500000, "available": true, "min_nights": 3 }
```

Response `200`: `{ "data": { "updated_nights": 31, "listing_id": 77 } }`.

### POST /shortlet/bookings (IDEMPOTENT)

```json
{ "listing_id": 77, "stayer_name": "Ada Obi", "stayer_email": "ada@example.com",
  "stayer_phone": "+2348030000000", "check_in": "2026-08-04",
  "check_out": "2026-08-07", "guests": 2, "nightly_rate_kobo": 9500000 }
```

Response `201`:

```json
{ "data": { "id": 5501, "listing_id": 77, "status": "confirmed",
  "check_in": "2026-08-04", "check_out": "2026-08-07", "nights": 3,
  "subtotal_kobo": 28500000, "levy_per_night_kobo": 500000,
  "levy_total_kobo": 1500000, "verification_state": "not_started",
  "direct_link": "https://casaproos.com/stay/5501?s=SIGNED",
  "created_at": "2026-08-01T09:00:00Z" },
  "meta": { "idempotent_replay": false } }
```

The levy is billed to the host unit through Billing (docs/api/billing.md,
`levies`/`invoice_items`); this module only records the per-night rate and the
computed total and fires the event. Levy amounts are kobo.

### POST /shortlet/bookings/{booking}/check-in (IDEMPOTENT)

Provisions the stack and returns what the stayer web session will render.

Response `200`:

```json
{ "data": { "booking_id": 5501, "status": "checked_in",
  "checked_in_at": "2026-08-04T15:02:00Z",
  "provisioning": {
    "badge": { "type": "STAYER", "token": "b_9fA2...", "name": "Ada Obi",
      "unit_label": "C-1204", "estate": "Marina Heights",
      "verify_url": "https://casaproos.com/v/b_9fA2...",
      "expires_at": "2026-08-07T12:00:00Z" },
    "gate_code": { "code": "480912", "qr_token": "g_7kQ...",
      "window_start": "2026-08-04T12:00:00Z",
      "window_end": "2026-08-07T12:00:00Z", "max_uses": null },
    "wifi_card": { "ssid": "Marina-Guest", "reveal_token": "w_31...",
      "wifi_qr": "WIFI:T:WPA;S:Marina-Guest;P:REVEAL;;",
      "expires_at": "2026-08-07T12:00:00Z" },
    "welcome_pack": { "checkin_instructions_html": "<p>...</p>",
      "support_phone": "+2348090000000",
      "house_rules_ack_required": true,
      "amenities": ["Pool", "Gym"] } } } }
```

This payload matches the SYNTHESIS 2.4 stayer first-five-minutes stack: STAYER
badge, gate code big plus QR, WiFi card reveal-on-hold with a native WiFi QR, and
a one-tap house rules action. Every credential carries an explicit `expires_at`.
The actual credential materials (gate code, badge token, WiFi password) are
minted by Access (docs/api/access.md) and WiFi (docs/api/wifi.md); this endpoint
composes their references and never stores plaintext WiFi passwords itself.

Minting delegation and audit boundary (normative, SEC-P2-11): check-in delegates
credential minting to the owning module Services. The Access Service mints the
gate code and STAYER badge and writes its own `audit_logs` rows; the WiFi Service
mints the WiFi card and writes its own row. Check-in then records a single
composed `booking.provisioned` audit row under the booking that references those
child issuances. Check-in runs under `throttle.credential-reveal` and requires
the caller to hold manager scope on the estate or owning-owner scope on the unit
(object-level check, not merely tenant membership).

Reveal boundary (normative, SEC-P2-11): the plaintext gate `code` is returned
only in this check-in response and in the stayer's own `GET /stay/{booking}`
session (the stayer already holds the code). After issuance, the owner/manager
`GET /shortlet/bookings/{booking}` returns credential references and status only
(see below), never the active gate code plaintext, so a manager cannot silently
re-read a stayer's live gate code on every read without a reveal audit. The WiFi
side is already reference-only (a `reveal_token`, not plaintext).

### GET /shortlet/bookings/{booking} (owner/manager, after issuance)

The owner/manager read returns credential status and references only; the active
gate code plaintext is never re-returned here after check-in.

```json
{ "data": { "id": 5501, "listing_id": 77, "status": "checked_in",
  "check_in": "2026-08-04", "check_out": "2026-08-07",
  "verification_state": "verified",
  "provisioning": {
    "badge": { "type": "STAYER", "status": "active",
      "verify_url": "https://casaproos.com/v/b_9fA2...",
      "expires_at": "2026-08-07T12:00:00Z" },
    "gate_code": { "status": "active", "code": null,
      "window_start": "2026-08-04T12:00:00Z",
      "window_end": "2026-08-07T12:00:00Z" },
    "wifi_card": { "ssid": "Marina-Guest", "status": "active",
      "reveal_token": null, "expires_at": "2026-08-07T12:00:00Z" } } } }
```

The `code` and `reveal_token` are null on the owner/manager read; retrieving the
plaintext requires the stayer's own `/stay/{booking}` session or a fresh audited
reveal on the owning module (Access / WiFi), never a silent re-read here.

### GET /stay/{booking} (OTP Bearer, before check-in)

```json
{ "data": { "booking_id": 5501, "status": "confirmed",
  "check_in": "2026-08-04", "check_out": "2026-08-07",
  "verification_state": "not_started",
  "steps": { "identity": "required", "house_rules": "required" },
  "provisioning": null } }
```

After check-in, `provisioning` carries the same object as the check-in response
so the stayer session and the trigger stay in parity.

### POST /stay/{booking}/identity (OTP Bearer)

```json
{ "id_document_upload_token": "u_id_9931", "selfie_upload_token": "u_self_2210",
  "id_type": "national_id" }
```

Response `202`:

```json
{ "data": { "verification_state": "pending",
  "driver": "IdentityDriver", "message": "Identity received, under review." } }
```

`IdentityDriver` is stubbed (the AI ID Intake vision automation may prefill
`stayer_profiles`, PLAYBOOK 7A). `verification_state` moves
`not_started -> pending -> verified|rejected`; a manager is the final authority
via `POST /shortlet/bookings/{booking}/verify`. Uploads go through the two-step
upload flow; identity media is on a private disk with retention purge per
SECURITY.md.

### POST /stay/{booking}/house-rules/accept (OTP Bearer)

```json
{ "signature_name": "Ada Obi", "accepted": true }
```

Response `200`: `{ "data": { "accepted_at": "2026-08-04T15:10:00Z",
  "house_rules_version": 3 } }`.

## 4. Automation Core events registered

Fired through `AutomationDispatcher` (PLAYBOOK 7A):

- `shortlet.listing_submitted` (payload: listing, unit, owner)
- `shortlet.listing_approved` / `shortlet.listing_rejected`
- `shortlet.booking_created` (host unit, nights, levy_total_kobo)
- `booking.confirmed` (stock automation: provision stack pre-stage)
- `shortlet.checked_in` -> triggers welcome pack delivery + WiFi card + badge
- `booking.provisioned` (payload: booking_id, badge_ref, gate_code_ref,
  wifi_card_ref): the single composed audit anchor for check-in that references
  the child Access and WiFi issuances (each separately audited by its Service)
- `shortlet.checkout` -> revocation sweep + turnover cleaner ticket (M6) +
  deposit inspection prompt (docs/api/deposits.md)
- `shortlet.identity_submitted` / `shortlet.verification_updated`
- `shortlet.levy_billed` (consumed by Billing to raise the per-night levy item)

Stock automation mapping: `booking.checkout -> revocation sweep + cleaner
turnover ticket + deposit inspection prompt` (PLAYBOOK 7A stock list).

## 5. Realtime events

Reverb channels (flag `realtime.enabled`, poll fallback 30s):

- `estate.{estate_id}`: `shortlet.booking_created`, `shortlet.checked_in`,
  `shortlet.verification_updated` for the manager inbox.
- `estate.{estate_id}.user.{owner_id}`: booking + verification updates for the
  host owner.
- Stayer sessions poll `GET /stay/{booking}` (no private Reverb channel for OTP
  sessions); provisioning readiness is delivered by push (docs/api/push.md,
  Stay category) and by the polled session view.

## 6. Security checklist

See docs/qa/checklists/shortlet.md. Load-bearing items: object-level ownership
on every listing/booking (owner touches only own units, stayer touches only own
booking); OTP token scoped to a single booking window, ability-restricted to
`stay:{booking_id}`/`me:badge`/`me:wifi` via `EnsureTokenAbilities`, and revoked
at checkout; check-in gated by manager or owning-owner object scope under
`throttle.credential-reveal`; identity media on private disk with signed URLs and
retention purge; each credential minted through its owning module Service and
separately audited, with a single composed `booking.provisioned` audit row; the
plaintext gate code returned only in the check-in response and the stayer's own
`/stay/{booking}` session and never re-returned on the owner/manager booking
read; levy amounts computed server-side in kobo; idempotency keys on booking
create, check-in, and checkout.
