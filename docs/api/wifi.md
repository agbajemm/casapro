# M9 WiFi and Connectivity

Owner: B3. Module: `app/Modules/Wifi`. Paths relative to `/api/v1`. Tenant
endpoints require `X-Estate-Id` (CONVENTIONS.md, PLAYBOOK Section 4).

## 1. Scope

M9 delivers the Connectivity Card and manages the networks behind it:

- `wifi_networks` CRUD, scope = estate | building | amenity | unit.
- `wifi_credentials` with encrypted-at-rest passwords (Laravel `Crypt`) and
  effective windows.
- Rotation schedule endpoints (e.g. every 90 days) with facility reminder tasks.
- `GET /me/wifi-cards`: the Connectivity Card (ssid, instructions, has_password,
  WiFi QR payload string).
- `POST /wifi-credentials/{id}/reveal`: audited, step-up beyond one's own unit,
  `throttle.credential-reveal`.
- Credential view audit list (admin).
- Guest network sharing rules.
- Stayer card expiry-at-checkout behavior.

Passwords are encrypted casts and never returned in list/card responses: the
plaintext is disclosed only through the audited reveal endpoint (PLAYBOOK 8A.5).
No money in this module.

## 2. Endpoints

All tenant-scoped (`X-Estate-Id`) unless marked otherwise.

### 2.1 Networks (facility/admin manage; residents read in-scope)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /wifi-networks | member | WifiNetworkPolicy@viewAny | throttle.default | In-scope networks for the caller; admin sees all. |
| POST | /wifi-networks | admin/facility | WifiNetworkPolicy@create | throttle.default | scope, scope_id, ssid, security_type, band notes, instructions. |
| GET | /wifi-networks/{network} | member | WifiNetworkPolicy@view | throttle.default | Single (no plaintext password). |
| PATCH | /wifi-networks/{network} | admin/facility | WifiNetworkPolicy@update | throttle.default | Instructions are rich text (SanitizedHtml). |
| DELETE | /wifi-networks/{network} | admin | WifiNetworkPolicy@delete | throttle.default | Soft delete. |

### 2.2 Credentials and rotation

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /wifi-networks/{network}/credentials | admin/facility | WifiCredentialPolicy@viewAny | throttle.default | Metadata only, no plaintext. |
| POST | /wifi-networks/{network}/credentials | admin/facility | WifiCredentialPolicy@create | throttle.default | password (encrypted at rest), effective window. |
| PATCH | /wifi-credentials/{credential} | admin/facility | WifiCredentialPolicy@update | throttle.default | Change window; new password creates a new version. |
| POST | /wifi-credentials/{credential}/reveal | member (own unit) / admin/facility | WifiCredentialPolicy@reveal | throttle.credential-reveal | Audited. Step-up beyond own unit. Returns plaintext. |
| GET | /wifi-networks/{network}/rotation | admin/facility | WifiRotationPolicy@view | throttle.default | Current rotation schedule + due date. |
| PUT | /wifi-networks/{network}/rotation | admin/facility | WifiRotationPolicy@update | throttle.default | Set interval (days) and reminder lead. |
| POST | /wifi-networks/{network}/rotate | admin/facility | WifiRotationPolicy@rotate | throttle.default | Issue a new credential version, close the prior. |

### 2.3 Connectivity Card (resident/stayer)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /me/wifi-cards | authenticated | WifiCardPolicy@viewOwn | throttle.default | Cards for the caller's active occupancy scopes. NO-TENANT. |
| GET | /me/wifi-cards/{network} | authenticated | WifiCardPolicy@viewOwn | throttle.default | Single card. NO-TENANT. |
| POST | /me/wifi-cards/{network}/share-guest | resident | WifiCardPolicy@shareGuest | throttle.default | Produce a shareable guest-network card (if permitted). |

`/me/wifi-cards*` are NO-TENANT: the card resolves from the caller's active
occupancy scopes, so Flutter renders the card without selecting an estate.

### 2.4 Credential view audit (admin)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /wifi-credential-views | admin | WifiCredentialViewPolicy@viewAny | throttle.default | Audit of reveals: who, when, which credential, scope. |

## 3. Request/response examples

### 3.1 POST /wifi-networks

Request:

```json
{
  "scope": "unit",
  "scope_id": 5031,
  "ssid": "PearlB-1204",
  "security_type": "WPA2",
  "band": "5GHz preferred",
  "instructions": "<p>Join <b>PearlB-1204</b>. Router is in the utility cupboard.</p>",
  "isp_contact": { "name": "Support", "phone": "+2348000000000" }
}
```

Response `201`:

```json
{
  "data": {
    "id": 611, "scope": "unit", "scope_id": 5031, "ssid": "PearlB-1204",
    "security_type": "WPA2", "band": "5GHz preferred", "has_password": false,
    "instructions_html": "…sanitized…", "rotation": { "interval_days": null, "due_at": null }
  }
}
```

### 3.2 POST /wifi-networks/{network}/credentials

Request (`password` is write-only, stored via encrypted cast):

```json
{ "password": "coral-canopy-19", "effective_from": "2026-07-20T00:00:00Z", "effective_to": null }
```

Response `201` (plaintext never echoed):

```json
{
  "data": {
    "id": 9001, "network_id": 611, "version": 1, "has_password": true,
    "effective_from": "2026-07-20T00:00:00Z", "effective_to": null,
    "rotation_due_at": "2026-10-18T00:00:00Z", "status": "active"
  }
}
```

### 3.3 GET /me/wifi-cards (the Connectivity Card)

Response `200`. The card carries the WiFi QR payload string but never the
plaintext password (`has_password` gates the reveal-on-hold affordance):

```json
{
  "data": [
    {
      "network_id": 611,
      "scope": "unit",
      "ssid": "PearlB-1204",
      "security_type": "WPA2",
      "has_password": true,
      "instructions_html": "…sanitized…",
      "wifi_qr": "WIFI:T:WPA;S:PearlB-1204;P:;;",
      "credential_id": 9001,
      "expires_at": null,
      "can_reveal": true,
      "can_rotate": false
    }
  ]
}
```

The `wifi_qr` string follows the `WIFI:T:{type};S:{ssid};P:{password};;` format
that iOS/Android join natively. On the base card the `P:` segment is empty; the
client fills the password into the QR only after a successful reveal, or the
reveal response returns a ready-to-render `wifi_qr_full`. `can_reveal` is true
for the caller's own unit scope; broader scopes require step-up (Section 3.4).

### 3.4 POST /wifi-credentials/{id}/reveal (audited, step-up beyond own unit)

Request for a credential outside the caller's own unit requires an armed step-up
window (core.md `/auth/step-up`); own-unit reveals do not. Response `200`:

```json
{
  "data": {
    "credential_id": 9001,
    "ssid": "PearlB-1204",
    "password": "coral-canopy-19",
    "wifi_qr_full": "WIFI:T:WPA;S:PearlB-1204;P:coral-canopy-19;;",
    "revealed_at": "2026-07-20T14:30:00Z"
  }
}
```

Every call writes a `wifi_credential_views` row (viewer, credential, scope,
timestamp, whether step-up was used) and is rate-limited by
`throttle.credential-reveal`. A reveal beyond own unit without step-up returns
`403 forbidden`, `fields.step_up: "required"`.

### 3.5 POST /wifi-networks/{network}/rotate

Response `201`:

```json
{
  "data": {
    "network_id": 611, "new_credential": { "id": 9044, "version": 2, "status": "active" },
    "previous_credential": { "id": 9001, "version": 1, "status": "retired" },
    "rotation_due_at": "2027-01-16T00:00:00Z"
  }
}
```

The new password is supplied in the request body (encrypted at rest) or
auto-generated; retiring the prior version is what the resident pre-notice and
facility task hang off (Section 4).

### 3.6 POST /me/wifi-cards/{network}/share-guest

Only valid for a network whose sharing rule permits residents to share the guest
card. Response `200`:

```json
{
  "data": {
    "ssid": "Pearl-Guest", "wifi_qr": "WIFI:T:WPA;S:Pearl-Guest;P:;;",
    "share_note": "Guest WiFi for Eko Pearl Towers.", "expires_at": null
  }
}
```

Guest network sharing rules (PLAYBOOK 3 M9): guest-scope networks are shareable
by residents; unit-scope networks are visible only to that unit's active
occupants and never shareable; who may view versus rotate is gated by
permissions, and reveal always applies (guest cards expose the QR/instructions,
not a raw admin-level password without a reveal).

### 3.7 GET /wifi-credential-views (admin audit)

Response `200`:

```json
{
  "data": [
    { "id": 2201, "credential_id": 9001, "network_ssid": "PearlB-1204",
      "viewer": { "id": 1187, "name": "Ada Obi" }, "scope": "unit", "stepped_up": false,
      "revealed_at": "2026-07-20T14:30:00Z" }
  ],
  "meta": { "next_cursor": "…" }
}
```

## 4. Stayer card expiry-at-checkout behavior

Stayer credentials are tied to the booking window (PLAYBOOK 3 M9). The card the
stayer sees (`GET /me/wifi-cards`) carries `expires_at` set to the booking
checkout time. Behavior:

- Before checkout: card is live, reveal permitted for the stayer's own unit
  scope.
- At checkout (`booking.checkout`, M10): M9 retires the stayer-scoped credential
  version, and `GET /me/wifi-cards` returns the card with `status: "expired"`
  and a client hint to render it visually expired (SYNTHESIS 2.4: every
  credential shows its expiry). Reveal on an expired card returns `409 conflict`,
  `code: conflict`.
- The revocation is server-side and part of the checkout revocation sweep, not a
  client action.

## 5. Automation Core events registered

- `wifi.network_created` / `wifi.credential_rotated` (payload: network_id,
  credential_id).
- `wifi.rotation_due` (payload: network_id, due_at) fired by the scheduler
  registry job; drives the facility task plus the resident pre-notice stock
  automation (PLAYBOOK 7A).
- `wifi.credential_revealed` (payload: credential_id, viewer_id, scope) audit
  anchor, feeds the Anomaly Sentinel for reveal-burst detection.

M9 consumes:

- `move_flow.completed` (move_in) and `booking.confirmed` / stayer check-in:
  delivers the Connectivity Card in-app + email (the auto-delivery stack).
- `occupancy.closed` (M1) and `booking.checkout` (M10): retires the occupant's
  unit/stayer-scoped credential visibility.

## 6. Realtime events

Personal channel `estate.{estate_id}.user.{user_id}`:

- `wifi.card_delivered`: signals a newly provisioned Connectivity Card (move-in
  or check-in) so the client shows it immediately.
- `wifi.card_expired`: on stayer checkout, instructs the client to render the
  card expired.

Console channel `estate.{estate_id}`:

- `wifi.rotation_due`: surfaces the facility rotation task on the operations
  board.

When `realtime.enabled` is false, the client picks these up on next fetch of
`/me/wifi-cards` (no aggressive poll; cards are low-frequency).

## 7. Security checklist

See docs/SECURITY.md, `SECURITY_REVIEW_wifi.md`. Key items: passwords use
encrypted Eloquent casts (Laravel `Crypt`), never returned in list/card
responses; plaintext only via `POST /wifi-credentials/{id}/reveal`, which is
audited to `wifi_credential_views`, rate-limited by `throttle.credential-reveal`,
and step-up-gated for any scope beyond the caller's own unit; instructions are
rich text passed through the SanitizedHtml allowlist (no `dangerouslySetInnerHTML`
elsewhere); object-level ownership so residents only reveal in-scope credentials;
unit-scope networks visible only to active occupants; stayer cards expire and
reject reveal at checkout; audit-chain rows on rotate and reveal.
