# M0 Platform Core (HQ), Auth, and Me

Owner: B1. Modules: `app/Modules/Core`, `app/Modules/HQ`. All paths are relative
to `/api/v1` unless written absolute. This file is law for builders and Flutter
agents (PLAYBOOK Section 6, CONVENTIONS.md).

## 1. Scope

M0 covers the platform spine that sits above every tenant:

- HQ estate onboarding wizard (create estate, branding, provision first admin),
  HQ-scoped, `hq_admin` only.
- Plans and per-estate feature flags.
- HQ metrics (global and per-estate rollups).
- AI usage metering read endpoints (per PLAYBOOK 7B: tokens, cost estimate,
  cache hit rate, batch share, per-surface breakdown).
- Impersonation start/stop (audited, step-up required, visible banner state).
- The canonical auth endpoint group (expanded here with examples).
- The `/me` group (identity, estates, occupancies, devices).
- Notification preferences base shape (GET/PUT). Messaging and push channel
  extensions live in messaging.md and push.md and only add keys under
  `channels`.
- In-app notifications list plus mark-read.
- `/uploads` two-step upload primitive consumed by every module.

HQ routes bypass tenancy (PLAYBOOK 4.3): they never send `X-Estate-Id`, they
name the estate in the path, and they are marked NO-TENANT. They still require
an `hq_admin` bearer token. All money in this file is integer kobo.

## 2. Endpoints

### 2.1 HQ platform (hq_admin, NO-TENANT)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /hq/estates | hq_admin | HqEstatePolicy@viewAny | throttle.default | Cursor list of all estates. |
| POST | /hq/estates | hq_admin | HqEstatePolicy@create | throttle.default | Onboarding step 1: name, slug, type, branding. IDEMPOTENT. |
| GET | /hq/estates/{estate} | hq_admin | HqEstatePolicy@view | throttle.default | Single estate with onboarding state. |
| PATCH | /hq/estates/{estate} | hq_admin | HqEstatePolicy@update | throttle.default | Branding, settings, status transitions. |
| GET | /hq/estates/{estate}/onboarding | hq_admin | HqEstatePolicy@view | throttle.default | Wizard progress (steps + completion). |
| PUT | /hq/estates/{estate}/onboarding | hq_admin | HqEstatePolicy@update | throttle.default | Advance/patch a wizard step. |
| POST | /hq/estates/{estate}/admins | hq_admin | HqEstatePolicy@provision | throttle.default | Onboarding final step: invite first estate_admin. IDEMPOTENT. |
| GET | /hq/plans | hq_admin | HqPlanPolicy@viewAny | throttle.default | Platform subscription plans. |
| GET | /hq/estates/{estate}/plan | hq_admin | HqPlanPolicy@view | throttle.default | Current plan assignment. |
| PUT | /hq/estates/{estate}/plan | hq_admin | HqPlanPolicy@assign | throttle.default | Change plan (effective immediately). |
| GET | /hq/estates/{estate}/features | hq_admin | HqFeaturePolicy@view | throttle.default | Resolved feature flags (plan defaults + overrides). |
| PUT | /hq/estates/{estate}/features | hq_admin | HqFeaturePolicy@update | throttle.default | Per-estate flag overrides. |
| GET | /hq/metrics | hq_admin | HqMetricsPolicy@view | throttle.default | Global dashboard rollup. |
| GET | /hq/estates/{estate}/metrics | hq_admin | HqMetricsPolicy@view | throttle.default | Per-estate rollup. |
| GET | /hq/ai-usage | hq_admin | HqAiUsagePolicy@view | throttle.default | Cross-estate metering, `?from`/`?to`. |
| GET | /hq/estates/{estate}/ai-usage | hq_admin | HqAiUsagePolicy@view | throttle.default | Per-estate metering, per-surface + cache. |
| POST | /hq/impersonation/start | hq_admin | ImpersonationPolicy@start | throttle.auth | Step-up required. Audited. Returns scoped session token. |
| POST | /hq/impersonation/stop | hq_admin | ImpersonationPolicy@stop | throttle.default | Ends the active impersonation, audited. |

### 2.2 Auth (canonical set, NO-TENANT)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /auth/register-invite | PUBLIC | none (guarded by token) | throttle.auth | Completes an invitation (M1). |
| POST | /auth/login | PUBLIC | none | throttle.auth | Password login, returns Sanctum token. |
| POST | /auth/otp/request | PUBLIC | none | throttle.otp | Stayer email OTP, uniform-time response. |
| POST | /auth/otp/verify | PUBLIC | none | throttle.otp | Verifies OTP, returns token. |
| POST | /auth/step-up | authenticated | none (self) | throttle.auth | Re-auth (password or TOTP), arms a 5-minute step-up window. |
| POST | /auth/logout | authenticated | none (self) | throttle.default | Revokes the current token. |

Stayer OTP token scoping: the token returned by `POST /auth/otp/verify` for a
shortlet stayer is minted with a restricted Sanctum ability set
(`stay:{booking_id}`, `me:badge`, `me:wifi` only) and an `EnsureTokenAbilities`
middleware rejects any other route for that token with `403 forbidden`,
independent of Policy detail (CONVENTIONS.md auth section, SECURITY.md 6.4,
shortlet.md). Full-resident and staff tokens keep their normal ability set.

New-device notification: a `POST /auth/login` or `POST /auth/otp/verify` from an
unrecognized device or IP emits a `security.new_device` notification (in-app +
email) through the standard notification stack (PLAYBOOK 8A.1). The notification
names the device, approximate location, and time and links to `GET /me/sessions`
so the account holder can revoke a session they do not recognize.

### 2.3 Me (authenticated, NO-TENANT)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /me | authenticated | none (self) | throttle.default | Current user profile. |
| GET | /me/estates | authenticated | none (self) | throttle.default | Estate memberships for the switcher. |
| GET | /me/occupancies | authenticated | none (self) | throttle.default | Active + historical occupancies. |
| POST | /me/devices | authenticated | none (self) | throttle.default | Register FCM device (push.md Addendum B). |
| DELETE | /me/devices/{device} | authenticated | DevicePolicy@delete | throttle.default | Deregister a device. |
| GET | /me/notification-preferences | authenticated | none (self) | throttle.default | Base preference shape. |
| PUT | /me/notification-preferences | authenticated | none (self) | throttle.default | Update channel/category matrix. |
| GET | /me/notifications | authenticated | none (self) | throttle.default | In-app list, `?after_id` delta supported. |
| GET | /me/notifications/unread-count | authenticated | none (self) | throttle.default | Polled every 30s when realtime off. |
| POST | /me/notifications/{notification}/read | authenticated | NotificationPolicy@markRead | throttle.default | Mark one read. |
| POST | /me/notifications/read-all | authenticated | none (self) | throttle.default | Mark all read. |

### 2.4 Two-factor authentication (authenticated, NO-TENANT)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /me/2fa/enroll | authenticated | TwoFactorPolicy@enroll | throttle.auth | Begin TOTP enrollment; returns a provisioning secret + `otpauth://` URI (and QR payload). No secret is active yet. |
| POST | /me/2fa/confirm | authenticated | TwoFactorPolicy@confirm | throttle.auth | Verify a code to activate TOTP; issues the one-time recovery codes (shown once). |
| POST | /me/2fa/disable | authenticated | TwoFactorPolicy@disable | throttle.auth | Step-up gated. Deactivates TOTP and invalidates recovery codes. |
| POST | /me/2fa/recovery-codes/regenerate | authenticated | TwoFactorPolicy@recovery | throttle.auth | Step-up gated. Reissues recovery codes (shown once), invalidating the prior set. |

TOTP is mandatory for `hq_admin`, `estate_admin`, `manager`, and `accountant`
(enforced at first login, PLAYBOOK 8A.1) and optional for residents. A privileged
role that has not confirmed TOTP is served `409 conflict` with
`fields.totp: "enrollment_required"` on any privileged surface and must complete
`enroll` then `confirm` before proceeding; `POST /auth/step-up {method: totp}`
presumes a secret confirmed here.

### 2.5 Sessions and tokens (authenticated, NO-TENANT)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /me/sessions | authenticated | SessionPolicy@viewAny | throttle.default | Active Sanctum tokens (device name, last used, ip, created). Distinct from `/me/devices` (FCM push registry). |
| DELETE | /me/sessions/{session} | authenticated | SessionPolicy@revoke | throttle.default | Revoke one token (the stolen-device control). `?scope=others` revokes all except the current token. |

### 2.6 NDPR data-subject rights (authenticated, NO-TENANT)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /me/data-export | authenticated | DataExportPolicy@create | throttle.auth | Step-up gated. Starts an async job assembling a signed archive of the user's data across modules (profile, messages, devices, invoices, occupancies). |
| GET | /me/data-export | authenticated | DataExportPolicy@view | throttle.default | Latest export job status and a short-TTL signed archive URL once `ready`. |
| POST | /me/deletion-request | authenticated | DeletionRequestPolicy@create | throttle.auth | Step-up gated. Files an NDPR deletion request; routes to the admin anonymization flow (2.7). |

### 2.7 Data-subject anonymization (admin, NO-TENANT)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /deletion-requests | admin | DataSubjectPolicy@viewAny | throttle.default | Pending NDPR deletion requests for review. |
| POST | /deletion-requests/{request}/anonymize | admin | DataSubjectPolicy@anonymize | throttle.default | Step-up gated. Audited. Replaces PII with a stable pseudonym on the user row and message authorship; preserves wallet, invoice, payment, deposit, and audit integers and references (ledger integrity, PLAYBOOK 8A.5). |

### 2.8 Uploads (authenticated)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /uploads | authenticated | UploadPolicy@create | throttle.default | Step 1 of two-step upload, returns `upload_token`. |

The `/me/*` and `/uploads` endpoints are NO-TENANT for identity but the upload
`scope` binds the eventual file to an estate path (`estates/{estate_id}/...`).

## 3. Request/response examples

### 3.1 POST /hq/estates (onboarding step 1)

Request (`Idempotency-Key: 6f...`):

```json
{
  "name": "Eko Pearl Towers",
  "slug": "eko-pearl",
  "type": "high_rise",
  "branding": { "logo_upload_token": "upl_9x...", "accent_hex": "#C9A961" }
}
```

Response `201`:

```json
{
  "data": {
    "id": 42,
    "name": "Eko Pearl Towers",
    "slug": "eko-pearl",
    "type": "high_rise",
    "status": "onboarding",
    "plan_id": null,
    "branding": { "logo_url": "https://.../signed", "accent_hex": "#C9A961" },
    "onboarding": { "step": "plan", "completed_steps": ["profile"] },
    "created_at": "2026-07-20T14:00:00Z"
  }
}
```

### 3.2 PUT /hq/estates/{estate}/features

Request:

```json
{ "overrides": { "wifi": true, "shortlet": false, "ai.concierge": true } }
```

Response `200`:

```json
{
  "data": {
    "resolved": { "wifi": true, "shortlet": false, "ai.concierge": true, "billing": true },
    "source": { "wifi": "override", "billing": "plan" }
  }
}
```

### 3.3 GET /hq/estates/{estate}/ai-usage

Response `200` (all counts are token integers, `cost_estimate` is kobo):

```json
{
  "data": {
    "range": { "from": "2026-07-01", "to": "2026-07-20" },
    "totals": { "input_tokens": 1840233, "output_tokens": 402881, "cost_estimate": 512300 },
    "cache": { "read_tokens": 1400000, "write_tokens": 90000, "hit_rate": 0.76 },
    "batch_share": 0.61,
    "by_surface": [
      { "surface": "concierge", "input_tokens": 900000, "output_tokens": 210000 },
      { "surface": "dunning", "input_tokens": 500000, "output_tokens": 120000 }
    ]
  },
  "meta": { "budget": { "daily_token_cap": 5000000, "used_pct": 0.37 } }
}
```

### 3.4 POST /hq/impersonation/start

Requires an armed step-up window (Section 3.6). Request:

```json
{ "estate_id": 42, "user_id": 1187, "reason": "billing support ticket #5521" }
```

Response `201`:

```json
{
  "data": {
    "impersonation_id": "imp_2a...",
    "token": "77|scoped-sanctum-token",
    "estate_id": 42,
    "acting_as": { "id": 1187, "name": "Ada Obi" },
    "banner": "You are viewing Eko Pearl Towers as Ada Obi.",
    "expires_at": "2026-07-20T15:00:00Z"
  }
}
```

Missing step-up returns `403 forbidden` with `fields.step_up: "required"`. The
start and stop both write `audit_logs` rows (actor = hq_admin, subject = user).

Impersonation attribution and limits (normative):

- The impersonation token carries an `impersonated_by` claim naming the real
  `hq_admin`. It is never indistinguishable from the target's own session.
- Every action performed under an impersonation token writes its `audit_logs`
  row with `actor` = the impersonating `hq_admin` and `on_behalf_of` = the
  target user. Attribution is always to the real actor, never solely the target.
- `RequireStepUp` denies the SECURITY.md Section 3 step-up actions (refunds,
  payout account changes, role grants, and the other listed destructive actions)
  under any impersonation token with `403 forbidden`, `fields.step_up:
  "denied_under_impersonation"`, regardless of an armed step-up window. An
  impersonation session therefore cannot issue a refund, change a payout account,
  or grant a role.

### 3.5 POST /auth/login

Request:

```json
{ "email": "ada@example.com", "password": "…", "device_name": "Pixel 8" }
```

Response `200`:

```json
{
  "data": {
    "token": "39|plaintext-sanctum-token",
    "user": { "id": 1187, "name": "Ada Obi", "email": "ada@example.com", "locale": "en", "totp_required": false }
  }
}
```

Invalid credentials return `401 unauthenticated` with uniform response timing
(PLAYBOOK 8A.1). Accounts with `totp_required: true` receive `409 conflict`,
`fields.totp: "required"`, and complete via `/auth/step-up`.

### 3.6 POST /auth/step-up

Request:

```json
{ "method": "totp", "code": "482913" }
```

Response `200`:

```json
{ "data": { "stepped_up_until": "2026-07-20T14:05:00Z" } }
```

Consumed by impersonation, WiFi reveals beyond own unit, deposit refunds,
payout changes, role grants, and exports.

### 3.7 GET /me

Response `200`:

```json
{
  "data": {
    "id": 1187,
    "name": "Ada Obi",
    "email": "ada@example.com",
    "phone": "+2348012345678",
    "avatar_url": "https://.../signed",
    "locale": "en",
    "totp_enabled": false,
    "is_hq_admin": false
  }
}
```

### 3.8 GET /me/estates

```json
{
  "data": [
    { "estate_id": 42, "name": "Eko Pearl Towers", "slug": "eko-pearl", "type": "high_rise",
      "roles": ["resident"], "branding": { "accent_hex": "#C9A961", "logo_url": "https://.../signed" } }
  ]
}
```

### 3.9 Notification preferences (base shape)

`GET /me/notification-preferences` response `200`:

```json
{
  "data": {
    "channels": { "in_app": true, "email": true, "push": false },
    "categories": {
      "money": { "in_app": true, "email": true, "push": true },
      "access": { "in_app": true, "email": false, "push": true },
      "community": { "in_app": true, "email": false, "push": false }
    },
    "quiet_hours": null
  }
}
```

`PUT` accepts the same shape (partial). Messaging (M14) and push add keys under
`categories` and `quiet_hours`; this file owns only the base three channels and
the money/access/community categories. Quiet-by-default is a product policy
(SYNTHESIS 2.5).

### 3.10 In-app notifications

`GET /me/notifications?after_id=880` response `200` (ascending for delta):

```json
{
  "data": [
    { "id": 881, "category": "access", "title": "Gate code used", "body": "Your code for Emeka was verified at Gate 1.",
      "deep_link": "casapro://access/logs/55021", "read_at": null, "created_at": "2026-07-20T13:59:00Z" }
  ],
  "meta": { "next_cursor": null, "unread_count": 3 }
}
```

`GET /me/notifications/unread-count` returns `{ "data": { "unread_count": 3 } }`.

### 3.11 POST /uploads (two-step, step 1)

Request:

```json
{ "scope": "avatar", "filename": "me.jpg", "mime": "image/jpeg", "size": 428113 }
```

Response `201`:

```json
{ "data": { "upload_token": "upl_9x...", "expires_at": "2026-07-20T14:15:00Z", "max_bytes": 8388608 } }
```

Direct binary is PUT to the signed target the client already holds, or the
scope permits direct multipart where a module file says so (CONVENTIONS.md).
The `upload_token` is then referenced by the consuming mutation (avatar update,
badge photo, inspection photo). All uploads pass the SECURITY.md pipeline (MIME
sniff, re-encode, EXIF GPS strip, size cap, private disk, signed URLs).

Token binding (normative): the `upload_token` is bound to the issuing user and
to the requested `scope`, is single-use, and expires 15 minutes after issue. The
consuming mutation rejects a token whose `scope` does not match the target
(`422 validation_failed`, `fields.upload_token`), so a token minted for `avatar`
cannot be replayed into `inspection`. A per-user upload rate ceiling applies
(SECURITY.md 10) to bound storage-exhaustion abuse; exceeding it returns
`429 throttled`.

### 3.12 TOTP enrollment

`POST /me/2fa/enroll` response `200` (secret is shown once, nothing active yet):

```json
{
  "data": {
    "secret": "JBSWY3DPEHPK3PXP",
    "otpauth_uri": "otpauth://totp/CasaPro:ada@example.com?secret=JBSWY3DPEHPK3PXP&issuer=CasaPro",
    "qr_svg_url": "https://.../signed/2fa-qr.svg",
    "status": "pending"
  }
}
```

`POST /me/2fa/confirm` request `{ "code": "482913" }`, response `200` (recovery
codes returned once and never re-shown):

```json
{
  "data": {
    "totp_enabled": true,
    "recovery_codes": ["4f2a-9c11", "8b7d-1e04", "a3c9-77f2", "de10-5b6c"],
    "confirmed_at": "2026-07-20T14:00:00Z"
  }
}
```

`POST /me/2fa/disable` and `POST /me/2fa/recovery-codes/regenerate` both require a
fresh step-up (Section 3.6); without it they return `403 forbidden`,
`fields.step_up: "required"`. Regenerate returns a fresh `recovery_codes` array
and invalidates the prior set.

### 3.13 Sessions and tokens

`GET /me/sessions` response `200`:

```json
{
  "data": [
    { "id": 5501, "device_name": "Pixel 8", "ip": "102.89.x.x", "current": true,
      "last_used_at": "2026-07-20T13:59:00Z", "created_at": "2026-07-01T08:00:00Z" },
    { "id": 5480, "device_name": "iPad", "ip": "197.210.x.x", "current": false,
      "last_used_at": "2026-07-18T21:10:00Z", "created_at": "2026-06-11T19:00:00Z" }
  ]
}
```

`DELETE /me/sessions/5480` returns `200` with `{ "data": { "revoked": 1 } }`;
`DELETE /me/sessions/5480?scope=others` revokes every token except the current
one and returns the count revoked. Revoking the current token is equivalent to
`POST /auth/logout`.

### 3.14 NDPR export and anonymization

`POST /me/data-export` (step-up gated) response `202`:

```json
{ "data": { "job_id": "exp_9x2...", "status": "processing", "requested_at": "2026-07-20T14:00:00Z" } }
```

`GET /me/data-export` response `200` once the job finishes:

```json
{
  "data": {
    "job_id": "exp_9x2...",
    "status": "ready",
    "archive_url": "https://.../signed/data-export.zip",
    "expires_at": "2026-07-20T15:00:00Z",
    "includes": ["profile", "messages", "devices", "invoices", "occupancies"]
  }
}
```

`POST /me/deletion-request` (step-up gated) files the request and returns `202`
with `{ "data": { "request_id": 71, "status": "pending" } }`. An admin then calls
`POST /deletion-requests/71/anonymize` (step-up gated, audited):

```json
{
  "data": {
    "request_id": 71,
    "status": "anonymized",
    "pseudonym": "user_71a4c9",
    "preserved": ["wallet", "invoices", "payments", "deposits", "audit_logs"],
    "anonymized_at": "2026-07-21T09:00:00Z"
  }
}
```

PII on the user row and message authorship is replaced with the stable
pseudonym; wallet, invoice, payment, deposit, and audit integers and references
are preserved so ledger and hash-chain integrity survive (PLAYBOOK 8A.5).

## 4. Automation Core events registered

M0 registers with the `AutomationDispatcher` (PLAYBOOK 7A):

- `estate.onboarded` (all wizard steps complete; payload: estate_id, plan_id).
- `estate.plan_changed` (payload: estate_id, from_plan, to_plan).
- `estate.feature_toggled` (payload: estate_id, flag, value).
- `impersonation.started` / `impersonation.stopped` (payload: hq_admin_id,
  estate_id, user_id, reason). Both are audit anchors.
- `ai.budget_threshold` (payload: estate_id, pct) fired at 80% and 100% by the
  metering rollup; drives the HQ + estate admin alerts and the degradation
  ladder (PLAYBOOK 7B.7).

M0 also owns the scheduler registry primitive but individual jobs register from
their own modules.

## 5. Realtime events

Personal channel `estate.{estate_id}.user.{user_id}`:

- `notification.created`: payload mirrors a `/me/notifications` row. Clients
  refresh the unread badge. When `realtime.enabled` is false, clients poll
  `/me/notifications/unread-count` every 30s (CONVENTIONS.md Realtime).

Console channel `estate.{estate_id}`:

- `impersonation.active`: signals the visible impersonation banner in the
  Estate Console for the duration of the session.

## 6. Security checklist

See docs/SECURITY.md, module checklist `SECURITY_REVIEW_core.md`. Key items:
`hq_admin` gate on every `/hq/*` route (outside team scope), step-up enforced on
impersonation, audit-chain rows on impersonation start/stop and plan/feature
changes, uniform-time auth responses and enumeration resistance, upload
pipeline on `/uploads`, and the throttle classes named above.
