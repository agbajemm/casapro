# API Contract: Push Notifications (Addendum B)

Owner: B9 (backend rail), F5 (Flutter). Read docs/api/CONVENTIONS.md and
docs/ADDENDUM_B.md first. Paths relative to `/api/v1`. No em dashes anywhere.
Push targets occupant roles only (residents and stayers); staff and admins have
no mobile app, so staff urgency stays on the realtime console.

## 1. Scope summary

Turns the stubbed `PushDriver` into a real FCM rail. Devices register on login
and on token rotation, list per user, and delete on logout, with server-side
pruning when the provider reports a token invalid. Notification preferences gain
per-category toggles, a quiet-hours window, and a message-preview level. Every
push carries a data payload with a `route` deep link plus `estate_id`, a category,
a collapse key, and a category-tuned TTL. Titles and bodies are redacted by
central templates (never balances, codes, passwords, OTPs, or private bodies).
Non-urgent categories are held during quiet hours and delivered as a morning
summary; an urgent set bypasses quiet hours. HQ reads delivery observability.

The push channel plugs into the existing Laravel notification stack: every
notification class gains a `toPush()` next to `toDatabase()` and `toMail()`. One
stack, three rails.

## 2. Endpoints

### Device lifecycle (`/me/*`, NO-TENANT, Bearer)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | `/me/devices` | Bearer NO-TENANT | DevicePolicy@register | throttle.default | Register/upsert by `fcm_token`; body `{fcm_token, platform, model, app_version}` |
| GET | `/me/devices` | Bearer NO-TENANT | DevicePolicy@viewAny | throttle.default | The caller's own devices only |
| DELETE | `/me/devices/{device}` | Bearer NO-TENANT | DevicePolicy@delete | throttle.default | On logout; owner-only |

### Notification preferences (`/me/*`, NO-TENANT, Bearer)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/me/notification-preferences` | Bearer NO-TENANT | NotificationPrefPolicy@view | throttle.default | Per-category toggles, quiet hours, preview level |
| PUT | `/me/notification-preferences` | Bearer NO-TENANT | NotificationPrefPolicy@update | throttle.default | Edit category toggles, quiet-hours window, `preview_level` |

### Observability (HQ, tenant-agnostic HQ scope)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/hq/push/deliveries` | Bearer (hq_admin) | HqPushPolicy@viewAny | throttle.default | `push_deliveries` log; filter `?estate=&status=&from=&to=` |
| GET | `/hq/push/summary` | Bearer (hq_admin) | HqPushPolicy@view | throttle.default | Sent, delivered-ish, pruned-token counts |

Preferences are NO-TENANT (a `/me` resource per CONVENTIONS.md) but category
behavior can be further narrowed per channel by M14 settings (docs/api/messaging.md)
and per estate for announcements.

## 3. Request and response examples

### POST /me/devices (register / rotate)

```json
{ "fcm_token": "fYx9...long...", "platform": "android",
  "model": "Tecno CH9", "app_version": "1.4.0" }
```

Response `200` (upsert; same physical device rotating its token replaces the old
row keyed by device install id):

```json
{ "data": { "id": 88, "platform": "android", "model": "Tecno CH9",
  "app_version": "1.4.0", "last_seen": "2026-07-20T14:00:00Z",
  "created_at": "2026-07-01T09:00:00Z" } }
```

Token rotation: the client re-POSTs on FCM `onTokenRefresh`; the server matches
the existing device row and swaps the token. Server-side pruning: when FCM
returns `UNREGISTERED`/invalid on a send, that device row is deleted and logged to
`push_deliveries` with `status: "pruned"`. `fcm_token` is access-controlled,
included in NDPR export, and destroyed on account deletion.

### GET /me/notification-preferences

```json
{ "data": {
  "categories": {
    "access": { "push": true },
    "money": { "push": true },
    "community": { "push": true },
    "operations": { "push": true },
    "stay": { "push": true },
    "announcements": { "push": true } },
  "quiet_hours": { "enabled": true, "start": "22:00", "end": "07:00",
    "timezone": "Africa/Lagos" },
  "preview_level": "sender" } }
```

### PUT /me/notification-preferences (canonical definition in core.md; push adds keys only)

```json
{ "categories": { "community": { "push": false } },
  "quiet_hours": { "start": "23:00", "end": "06:30" },
  "preview_level": "generic" }
```

Response `200` returns the merged preference object. `preview_level` is one of
`full`, `sender`, `generic` (default `sender` per B3). Category set is fixed:
`access`, `money`, `community`, `operations`, `stay`, `announcements` (B4).

### The push data payload (what FCM carries, per B4)

Delivered as an FCM data message so the app routes it identically to email deep
links. Notification title/body are set by the redacted category template:

```json
{ "notification": { "title": "Guest at the gate",
    "body": "Your guest Chidinma has arrived." },
  "data": { "route": "/access/gate-logs/55210", "estate_id": "3",
    "category": "access", "collapse_key": "gate-arrival-55210",
    "notification_id": "9f2a" },
  "android": { "collapse_key": "gate-arrival-55210",
    "notification": { "channel_id": "access" }, "ttl": "1800s" },
  "apns": { "headers": { "apns-collapse-id": "gate-arrival-55210",
    "apns-expiration": "1721484000" },
    "payload": { "aps": { "thread-id": "access" } } } }
```

Collapse keys group bursts (one visible notification per chat channel, per
invoice, per ticket, per gate arrival). Android `channel_id` and iOS `thread-id`
map to the B4 category. TTL is per category: a gate arrival expires in 1800s
(30 min); a receipt has a long/no TTL. Category TTL table (B4 guidance):

| Category | Default TTL | Quiet-hours behavior |
|---|---|---|
| access | 1800s | urgent set, bypasses quiet hours |
| money | long | held during quiet hours |
| operations | long | held during quiet hours |
| stay | long | held during quiet hours |
| community | 3600s (mentions/replies), coalesced otherwise | mention/reply/@everyone immediate, else held/coalesced |
| announcements | long | held unless management flags urgent |

### Redaction rule (B3, referenced, enforced centrally)

Titles and bodies NEVER contain: balances or amounts owed, gate or access codes,
WiFi passwords, OTPs, or private message bodies beyond a short preview. Category
templates render redaction-safe copy ("New payment receipt is ready",
"3 new messages in General", "You were mentioned by Ada"); full detail lives one
tap away behind the `route` deep link and the app's auth. `preview_level` further
narrows community previews (`full` short body, `sender` name only, `generic`
count only). This rule is ratified into SECURITY.md by the security-architect.

### GET /hq/push/summary

```json
{ "data": { "window": "2026-07-13..2026-07-20",
  "sent": 18422, "delivered_estimate": 17980, "pruned_tokens": 143,
  "by_category": { "access": 9110, "money": 3200, "community": 4102,
    "operations": 980, "stay": 640, "announcements": 390 } } }
```

## 4. Quiet-hours and urgent-set semantics

- **Hold:** non-urgent categories (money, operations, stay, most community,
  non-flagged announcements) generated inside a user's quiet-hours window are not
  pushed live; they are queued.
- **Morning summary:** at quiet-hours end the queued items collapse into one
  summary push per user ("You have 4 updates from last night") routing to the
  notification center; the individual in-app and email entries already exist and
  are unchanged.
- **Urgent-set bypass (always delivered, ignores quiet hours):** visitor at gate,
  SOS acknowledgment, security notices from management, and manager @everyone
  where the estate setting allows. The urgent set is defined server-side per B2
  and is not user-editable (safety floor).
- Quiet hours default 22:00 to 07:00 Africa/Lagos, per-user editable.

## 5. Automation Core events registered

Push is a delivery rail, not a domain, so it registers no new domain triggers; it
consumes existing events through the notification stack. It does emit
observability signals:

- `push.token_pruned` (provider-invalid token removed)
- `push.quiet_hours_held` (item deferred to morning summary)
- `push.morning_summary_sent`

## 6. Realtime events

None. Push is itself the out-of-band rail; in-app realtime stays on Reverb
(CONVENTIONS.md) with the 30s poll fallback. Foreground FCM messages for a screen
the user is already on are suppressed to a silent list update by the client
(ADDENDUM_B B5), not by a new endpoint.

## 7. Security checklist

See docs/qa/checklists/push.md. Load-bearing items: device registry enforces
ownership (a user registers, lists, and deletes only their own devices, and no
endpoint lets a user trigger arbitrary push to others); redaction rule holds
across every category template (no balances, codes, passwords, OTPs, or private
bodies in title/body); tokens are access-controlled, in the NDPR export, and
destroyed on account deletion; provider-invalid pruning works and is logged;
urgent-set bypass is server-defined and not user-editable; HQ observability
endpoints are `hq_admin` only; quiet-hours holds and collapse keys asserted with
the fake driver in CI (B6).
