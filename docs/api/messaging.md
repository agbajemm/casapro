# M14 Community Messaging (API contract)

Owner: B8 (Addendum A). Follows docs/api/CONVENTIONS.md and docs/ADDENDUM_A.md
Section A4 exactly. Paths relative to `/api/v1`. Tenant-scoped; `X-Estate-Id`
required on every call. Group channels only; one-to-one DMs are deferred
(DECISIONS.md).

## 1. Scope

WhatsApp-style group messaging per estate: channel list with unread counts,
channel creation and member management (admin), cursor and delta message reads,
IDEMPOTENT message send with upload-token attachments and structured mention
parsing, a server-enforced 15-minute edit window, soft delete plus audited admin
hard-delete, a fixed v1 reaction set, message report, read-pointer advance,
co-member-only mention autocomplete, per-channel mute (8h/1w/forever),
notification-preference channel scopes, and an AI "catch me up" summary
(degradable). Object-level boundary is channel membership: a non-member 403s on
every read, send, react, and attachment URL.

## 2. Endpoints

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /channels | Bearer | ChannelPolicy@viewAny | throttle.default | Mine only, with unread counts |
| POST | /channels | Bearer | ChannelPolicy@create | throttle.default | Manager, or resident if setting on |
| GET | /channels/{id} | Bearer | ChannelPolicy@view | throttle.default | Detail + my membership + settings |
| POST | /channels/{id}/members | Bearer | MembershipPolicy@add | throttle.default | Admin add member(s) |
| DELETE | /channels/{id}/members/{userId} | Bearer | MembershipPolicy@remove | throttle.default | Admin remove; audited |
| PATCH | /channels/{id}/members/{userId} | Bearer | MembershipPolicy@setRole | throttle.default | Grant/revoke channel_admin |
| GET | /channels/{id}/messages | Bearer | MessagePolicy@viewAny | throttle.default | `?cursor` (history) or `?after_id` (delta, ascending) |
| POST | /channels/{id}/messages | Bearer | MessagePolicy@create | throttle.messaging-send | IDEMPOTENT. Attachments by upload_token[]; mentions parsed |
| PATCH | /messages/{id} | Bearer | MessagePolicy@update | throttle.messaging-send | 15-min edit window, server-enforced |
| DELETE | /messages/{id} | Bearer | MessagePolicy@delete | throttle.default | Soft; admin hard-delete with reason, audited |
| POST | /messages/{id}/reactions | Bearer | ReactionPolicy@add | throttle.messaging-send | Fixed emoji set v1; per-user toggle |
| DELETE | /messages/{id}/reactions | Bearer | ReactionPolicy@remove | throttle.messaging-send | Remove own reaction; body `{emoji}` |
| POST | /messages/{id}/report | Bearer | ReportPolicy@create | throttle.default | Feeds moderation + AI triage |
| POST | /channels/{id}/read | Bearer | ChannelPolicy@read | throttle.default | Advance last_read pointer |
| GET | /channels/{id}/members | Bearer | MembershipPolicy@search | throttle.default | `?search=` mention autocomplete, co-members only |
| POST | /channels/{id}/mute | Bearer | ChannelPolicy@mute | throttle.default | duration: 8h \| 1w \| forever \| off |
| GET | /me/notification-preferences | Bearer | none (self) NO-TENANT | throttle.default | Canonical definition in core.md; M14 ONLY adds channel-scope keys |
| PUT | /me/notification-preferences | Bearer | none (self) NO-TENANT | throttle.default | Per-channel notify levels; base matrix owned by core.md |
| POST | /channels/{id}/catch-up | Bearer | ChannelPolicy@catchUp | throttle.ai | AI summary of unread; SSE optional; degradable |

The fixed v1 emoji set is exactly: `thumbs_up`, `heart`, `clap`, `laugh`, `sad`,
`fire`. Any other value returns `422 validation_failed`.

## 3. Examples

### GET /channels (mine, unread counts)

```json
{
  "data": [
    { "id": 1, "type": "estate", "name": "General", "official": true, "unread": 3, "last_message_at": "2026-07-20T14:02:00Z", "muted_until": null },
    { "id": 8, "type": "building", "name": "Block B", "official": true, "unread": 0, "last_message_at": "2026-07-20T09:10:00Z", "muted_until": "2026-07-21T09:00:00Z" }
  ]
}
```

`official: true` marks estate/building channels (gold marker in the UI, per
SYNTHESIS 2.4). Membership follows occupancy: `OccupancyActivated` joins
estate/building channels, `OccupancyClosing` removes the member (history
retained, access lost).

### GET /channels/{id}/messages

History uses `?cursor` (descending, cursor-paginated). Live tail uses
`?after_id={id}` (ascending, for the 8s poll while a channel is open).

```json
{
  "data": [
    {
      "id": 55012,
      "sender": { "user_id": 44, "name": "Ada O.", "unit": "B4-12" },
      "body": "Water is back on our line @everyone",
      "kind": "user",
      "reply_to": null,
      "mentions": [ { "is_everyone": true } ],
      "attachments": [],
      "reactions": [ { "emoji": "thumbs_up", "count": 5, "me": true } ],
      "edited_at": null,
      "pinned_at": null,
      "created_at": "2026-07-20T14:02:00Z"
    }
  ],
  "meta": { "next_cursor": "eyJpZCI6NTUwMTJ9", "per_page": 25 }
}
```

### POST /channels/{id}/messages (IDEMPOTENT)

Headers include `Idempotency-Key` (supports optimistic send with server
reconciliation). Attachments are prior upload tokens. Mentions are sent as
structured references, not parsed from free text, so authorship cannot be
spoofed:

```json
{
  "data": {
    "body": "Please see the notice, @[44] and @[51]",
    "reply_to_id": 55010,
    "attachments": ["utok_img_a1..."],
    "mentions": [ { "user_id": 44 }, { "user_id": 51 } ],
    "everyone": false
  }
}
```

Mention parsing contract: each `mentions[].user_id` must be a current co-member
of the channel (else that entry is dropped and a `meta.dropped_mentions` list is
returned); the client renders `@[id]` tokens in `body` against the returned
`mentions`. `everyone: true` is accepted only from a `channel_admin` (else
`403 forbidden`); `message_mentions` rows persist with `is_everyone` set.

Response 201:

```json
{
  "data": { "id": 55013, "kind": "user", "created_at": "2026-07-20T14:05:00Z", "mentions": [ { "user_id": 44 }, { "user_id": 51 } ] },
  "meta": { "idempotent_replay": false, "dropped_mentions": [] }
}
```

### PATCH /messages/{id} (15-minute window)

```json
{ "data": { "body": "Edited: water is back on the B line." } }
```

Only the author, within 15 minutes of `created_at`, server-enforced. Outside the
window returns `409 conflict` with `message: "The 15-minute edit window has
closed."`. A successful edit sets `edited_at` (renders "edited").

### DELETE /messages/{id}

Author soft-delete renders "message deleted" and keeps the row. A `channel_admin`
hard-delete removes content for policy violations and requires a reason, which is
written to `audit_logs`:

```json
{ "data": { "hard": true, "reason": "Harassment, estate policy 4.2" } }
```

### POST /messages/{id}/reactions

```json
{ "data": { "emoji": "fire" } }
```

Toggling the same emoji again (or `DELETE` with `{ "emoji": "fire" }`) removes
it. `message_reactions` is unique per `(message, user, emoji)`.

### POST /channels/{id}/read

```json
{ "data": { "last_read_message_id": 55013 } }
```

Advances the pointer, zeroes the unread count, and drives the "new messages"
divider. Idempotent by nature; a lower id than the stored pointer is ignored.

### GET /channels/{id}/members?search=ad (mention autocomplete)

Scoped to co-members of this channel only, never the estate directory, to
prevent enumeration:

```json
{ "data": [ { "user_id": 44, "name": "Ada O.", "unit": "B4-12", "role": "member" } ] }
```

### POST /channels/{id}/mute

```json
{ "data": { "duration": "8h" } }
```

Mute silences everything except `@everyone` from managers (and only if the
estate setting allows the override). `duration: "off"` clears the mute.

### PUT /me/notification-preferences (channel scopes, NO-TENANT)

Extends the base preference matrix (owned by core.md) with per-channel notify
levels. Quiet-by-default (SYNTHESIS 2.5): mentions and replies are immediate;
new-message chatter defaults to an hourly digest; reactions coalesce.

```json
{
  "data": {
    "channels": {
      "1": { "new_messages": "digest_hourly" },
      "8": { "new_messages": "off" }
    },
    "reactions": "coalesced",
    "mentions": "immediate",
    "replies": "immediate"
  }
}
```

`new_messages` per channel is one of `immediate`, `digest_hourly`, `digest_daily`,
`off`.

### POST /channels/{id}/catch-up (AI, degradable, SSE optional)

Summarizes the caller's unread messages (fast tier, lean message DTO, ai_cache
keyed on channel plus message range). With `?stream=1` the response is
`text/event-stream` per CONVENTIONS SSE. When AI is disabled:

```json
{ "data": { "status": "ai_disabled", "message": "Catch me up needs CasaPro Intelligence. Scroll up to read what you missed." } }
```

## 4. Automation Core events

- `ChannelMessagePosted` (drives mention/reply/new-message notifications per the
  Addendum A2 matrix)
- `MessageMentioned`, `MessageReplied`, `MessageReactionAdded` (coalesced)
- `MemberAddedToChannel`, `MemberMadeChannelAdmin`, `MessageRemovedByModerator`
- `MessageReported` (fast-tier triage, batched via BatchDispatcher)

Membership automation is consumed, not fired here: `OccupancyActivated` joins
channels, `OccupancyClosing` removes the member. M7 `BroadcastSent` may cross-post
a pinned system message (broadcast bridge).

## 5. Realtime and polling

When `realtime.enabled`, websocket events fire on the private channel
`estate.{estate_id}.channel.{channel_id}`:

- `message.created` (payload mirrors a message resource from Section 3)
- `message.updated` (edit), `message.deleted` (soft or hard)
- `reaction.changed` (`{ message_id, emoji, count, actor_user_id }`)
- `member.changed` (`{ user_id, action: "added" | "removed" | "role" }`)
- `read.advanced` (personal, on `estate.{estate_id}.user.{user_id}` for unread badge)

When realtime is disabled, clients poll two shapes per CONVENTIONS:

- Open channel, every 8s: `GET /channels/{id}/messages?after_id={lastId}`
  returns ascending new messages plus reaction/edit deltas in the same envelope.
- Badge counts, every 30s: `GET /channels` returns per-channel `unread` totals.

Optimistic send reconciles against the `Idempotency-Key`: the echoed
`message.created` (or the 201 body) replaces the pending local bubble.

## 6. Security checklist

See docs/SECURITY.md (messaging section appended per Addendum A5) and
docs/qa/checklists/messaging.md. Every read and write is membership-policy
checked (non-member 403 on list, send, react, and attachment URLs); attachment
signed URLs are short-TTL and membership-checked at issue; sends carry the
`throttle.messaging-send` per-user throttle plus channel slow mode; `@everyone`
is permission-gated and audited; mention autocomplete is co-member scoped; edit
and delete windows are server-enforced; moderator hard-deletes are audited with a
reason; and message content is excluded from AI context and logs except the
explicit catch-up and report-triage flows.
