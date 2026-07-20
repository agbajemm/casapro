# M7 Community and Comms (API contract)

Owner: B4. Follows docs/api/CONVENTIONS.md exactly. Paths relative to `/api/v1`.
Tenant-scoped; `X-Estate-Id` required on every call.

## 1. Scope

Broadcasts (compose once to in-app plus email, segment preview by building, role,
or arrears status, send; plus an AI-assist draft endpoint that degrades without a
key), announcements feed, polls and AGM voting (anonymous ballot option,
one-vote-per-unit mode, results certification), community marketplace listings
with report/moderation, the document vault (estate docs visible to residents and
per-unit private docs, both served via short-TTL signed URLs), estate handbook
pages, and the notification center list. Notification preferences and the device
registry live in docs/api/core.md and docs/api/push.md; this file cross-references
them. Notification philosophy is quiet-by-default (SYNTHESIS 2.5): digests and
coalescing over pings, immediate only for personal events.

## 2. Endpoints

### Broadcasts and announcements

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /broadcasts | Bearer | BroadcastPolicy@viewAny | throttle.default | Sent + draft list |
| POST | /broadcasts | Bearer | BroadcastPolicy@create | throttle.default | Compose draft; segment json |
| POST | /broadcasts/segment-preview | Bearer | BroadcastPolicy@preview | throttle.default | Count + sample by building/role/arrears |
| POST | /broadcasts/{id}/send | Bearer | BroadcastPolicy@send | throttle.default | Advances `draft -> sent` under a row lock, then fans out in-app + email queued. A replayed send is a no-op or `409 conflict`, never a double-send |
| POST | /broadcasts/ai-draft | Bearer | BroadcastPolicy@create | throttle.ai | AI-assist draft; SSE optional; degradable |
| GET | /announcements | Bearer | AnnouncementPolicy@viewAny | throttle.default | Feed, cursor, newest first |
| GET | /announcements/{id} | Bearer | AnnouncementPolicy@view | throttle.default | Detail |
| POST | /announcements | Bearer | AnnouncementPolicy@create | throttle.default | Manager post |

### Polls and AGM voting

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /polls | Bearer | PollPolicy@viewAny | throttle.default | Active + closed |
| POST | /polls | Bearer | PollPolicy@create | throttle.default | options[], mode, anonymous, closes_at |
| GET | /polls/{id} | Bearer | PollPolicy@view | throttle.default | Detail + live tallies (if allowed) |
| POST | /polls/{id}/vote | Bearer | VotePolicy@cast | throttle.default | One-vote-per-unit or per-person |
| GET | /polls/{id}/results | Bearer | PollPolicy@results | throttle.default | Certified or live results |
| POST | /polls/{id}/certify | Bearer | PollPolicy@certify | throttle.default | Manager, step-up; freezes result |

### Marketplace, documents, handbook, notifications

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /marketplace | Bearer | MarketplacePolicy@viewAny | throttle.default | Approved listings |
| POST | /marketplace | Bearer | MarketplacePolicy@create | throttle.default | Photos by upload_token[] |
| GET | /marketplace/{id} | Bearer | MarketplacePolicy@view | throttle.default | Detail |
| DELETE | /marketplace/{id} | Bearer | MarketplacePolicy@delete | throttle.default | Owner or moderator; soft delete |
| POST | /marketplace/{id}/report | Bearer | MarketplacePolicy@report | throttle.default | Feeds moderation queue |
| POST | /marketplace/{id}/moderate | Bearer | MarketplacePolicy@moderate | throttle.default | Manager approve/hide/remove |
| GET | /documents | Bearer | DocumentPolicy@viewAny | throttle.default | scope=estate\|unit; unit filtered to own |
| POST | /documents | Bearer | DocumentPolicy@create | throttle.default | upload_token, scope, unit_id? |
| GET | /documents/{id} | Bearer | DocumentPolicy@view | throttle.credential-reveal | Returns short-TTL signed URL |
| DELETE | /documents/{id} | Bearer | DocumentPolicy@delete | throttle.default | Soft delete |
| GET | /handbook | Bearer | HandbookPolicy@viewAny | throttle.default | Estate handbook pages |
| GET | /handbook/{slug} | Bearer | HandbookPolicy@view | throttle.default | Page detail (rich text) |
| PUT | /handbook/{slug} | Bearer | HandbookPolicy@update | throttle.default | Manager edit |
| GET | /notifications | Bearer | NotificationPolicy@viewAny | throttle.default | Notification center list, cursor |
| POST | /notifications/read | Bearer | NotificationPolicy@markRead | throttle.default | Mark ids or all read |

Notification preferences (`GET/PUT /me/notification-preferences`, extended with
channel scopes for M14) are owned by docs/api/core.md and docs/api/messaging.md;
device registration (`POST /me/devices`) is in docs/api/push.md.

## 3. Examples

### POST /broadcasts/segment-preview

Segment by building, role, or arrears status without sending:

```json
{ "data": { "segment": { "building_ids": [4, 5], "roles": ["owner", "tenant"], "arrears": "overdue" } } }
```

Response 200:

```json
{
  "data": {
    "recipient_count": 87,
    "sample": [ { "unit": "B4-12", "name": "Ada O." }, { "unit": "B5-03", "name": "Tunde A." } ],
    "channels": { "in_app": 87, "email": 81 }
  }
}
```

`email` count is lower where recipients disabled broadcast email. The count is
computed server-side; the client cannot enumerate the full recipient list.

### POST /broadcasts/ai-draft (degradable, SSE optional)

Manager supplies intent bullets; the Broadcast Composer drafts in estate voice.
When AI is enabled and `?stream=1` the response is `text/event-stream` per
CONVENTIONS SSE (delta then done). Non-streaming returns the draft in the
envelope. When AI is disabled it returns the designed disabled state:

```json
{ "data": { "status": "ai_disabled", "message": "AI drafting needs CasaPro Intelligence. Write your broadcast below and send it now." } }
```

### POST /polls (AGM voting modes)

```json
{
  "data": {
    "question": "Approve the 2027 service charge budget?",
    "options": [ { "label": "Approve" }, { "label": "Reject" } ],
    "mode": "one_per_unit",
    "anonymous": true,
    "closes_at": "2026-08-01T18:00:00Z"
  }
}
```

`mode` is `one_per_unit` (a single ballot per unit, cast by any active occupant)
or `one_per_person`. `anonymous: true` stores votes without a voter reference on
the ballot row (a separate has-voted marker prevents double voting), so results
cannot be traced to a person.

### POST /polls/{id}/vote

```json
{ "data": { "option_id": 2201 } }
```

A second vote from the same unit under `one_per_unit` returns `409 conflict`
with `code: conflict`, `message: "This unit has already voted."`.

### POST /polls/{id}/certify

Manager only, step-up required. Freezes the tally, records the certifier and a
`certified_at`, and makes `/polls/{id}/results` return the certified snapshot.

```json
{ "data": { "id": 55, "certified": true, "certified_by": 44, "certified_at": "2026-08-01T18:05:00Z" } }
```

### GET /documents/{id}

Returns a short-TTL signed URL rather than the file bytes. Per-unit private docs
(tenancy agreement, receipts, insurance) are visible only to that unit's active
occupants; estate-scope docs are visible to all residents.

```json
{
  "data": {
    "id": 9002,
    "scope": "unit",
    "unit_id": 312,
    "name": "Tenancy agreement 2026.pdf",
    "signed_url": "https://cdn.casaproos.com/e/7/docs/...?sig=...&exp=1721480000"
  }
}
```

## 4. Automation Core events

- `BroadcastSent` (payload: broadcast_id, recipient_count): may cross-post into
  the M14 General channel as a pinned system message (broadcast bridge)
- `AnnouncementPosted`
- `PollCreated`, `PollClosed`, `PollCertified`
- `MarketplaceListingReported` (feeds moderation, AI triage when enabled)
- `DocumentAdded`

Every event lands in-app and by email per PLAYBOOK 2.11 through the shared
notification stack, honoring per-user preferences (quiet-by-default).

## 5. Realtime events

On `estate.{estate_id}` and `estate.{estate_id}.user.{user_id}` when
`realtime.enabled`:

- `announcement.posted`, `broadcast.sent` (badge count)
- `poll.closed`, `poll.certified`
- `notification.created` (drives the notification center badge)

Realtime disabled: notification and badge counts poll at 30s.

## 6. Security checklist

See docs/SECURITY.md Section 8A (authorization 8A.2, files 8A.4, AI 8A.9) and
docs/qa/checklists/community.md. Document signed URLs are short-TTL and
membership/ownership checked at issue, anonymous poll ballots are unlinkable
from the voter while still preventing double votes, marketplace rich text and
uploads pass the sanitizer and file pipeline, and certification is step-up gated
and audited.
