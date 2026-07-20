# CasaPro OS, Addendum A: Community Messaging (M14)

This is a mid-build scope addition to docs/PLAYBOOK.md. Save it as `docs/ADDENDUM_A.md`, then paste the Injection Prompt (Section A7) into the running Fable orchestrator session. It is written to slot into the live program without breaking the frozen-contract discipline: the contract amends through `docs/api/CHANGELOG.md`, the security-architect reviews before build, and ownership stays inside new exclusive paths.

---

## A1. What M14 is

WhatsApp-style community messaging inside each estate. Residents belong to channels (groups), send text and media, tag individuals or everyone, react to messages, and every meaningful action produces notifications delivered in-app AND by email per the playbook's Section 2.11 rule. This module is expected to become the highest daily-engagement surface in the product, so it inherits the full design, security, automation, and token-economy standards.

Scope for this program: **group channels only.** One-to-one direct messages are explicitly deferred (record in DECISIONS.md); they carry a different privacy and moderation surface and will be Addendum-scoped later.

## A2. Functional specification

**Channels.**
- Types: `estate` (one default General channel, auto-created at estate onboarding, all active occupants auto-membered), `building` (auto-membership by building), `group` (interest groups: created by managers, or by residents when the estate setting `community.resident_created_groups` is on, with optional manager approval).
- Channel roles: `channel_admin` (estate managers always; designated residents optionally) and `member`. Channel admins: pin messages, delete any message, mute/remove members, toggle slow mode, use @everyone.
- Membership follows occupancy: the Automation Core listens to `OccupancyActivated` (join estate + building channels) and `OccupancyClosing` (remove from all channels; server-side history is retained per the estate retention setting, but the departed member loses all access). Shortlet stayers are excluded from resident channels by default; estate setting `community.stayer_channel` can enable a separate Guests channel scoped to active bookings.

**Messages.**
- Text up to 4,000 chars; attachments (images, short video, PDF/docs) through the existing SECURITY.md upload pipeline (re-encode, MIME sniff, size caps, private disk, signed URLs); reply-to referencing (light threading: a reply carries `reply_to_id` and renders the quoted snippet); edit within 15 minutes (shows "edited"); soft delete (renders "message deleted"; hard content removal available to channel admins for policy violations, audited).
- Mentions: `@name` (autocomplete searches co-members of that channel only, never the estate directory, to prevent enumeration) and `@everyone` (restricted to channel admins by default; estate setting can widen). Mentions store as structured `message_mentions` rows, not just text.
- Reactions: a fixed emoji set v1 (thumbs up, heart, clap, laugh, sad, fire) with counts and per-user toggle.
- Read state: per-member `last_read_message_id` pointer driving unread counts and the "new messages" divider. No per-message read receipts in v1.
- Pinned messages per channel; report-message flow feeding moderation.

**Notifications (engineered so email stays welcome, not spam).** All delivery rides the existing Laravel notification stack (database + queued mail; push via the stubbed PushDriver; realtime badge via Reverb when enabled). Default per-user matrix, overridable per channel in notification preferences:

| Event | In-app | Email |
|---|---|---|
| You are mentioned, or @everyone fires | Immediate | Immediate |
| Reply to your message | Immediate | Immediate |
| Reaction on your message | Immediate | Coalesced (one email per message per 30-min window, "Ada and 4 others reacted") |
| New message in your channel | Immediate badge/unread | Digest (default hourly during 7:00 to 22:00 Africa/Lagos; user can switch to per-message, daily, or off) |
| Added to a channel / made channel admin | Immediate | Immediate |
| Your message removed by a moderator | Immediate | Immediate |

Per-channel mute (8h / 1 week / forever) silences everything except @everyone from managers, which respects the mute only if the estate setting allows. Every email deep-links to the exact message on web and mobile.

**Realtime:** websocket events on `estate.{id}.channel.{id}` when `realtime.enabled`; otherwise the clients poll a delta endpoint (`?after_id=`) every 8 seconds while a channel is open and every 30 seconds for badge counts. Optimistic send with server reconciliation.

**Moderation and CasaPro Intelligence hooks (assistive, human-decided, token-economy compliant):**
- Report triage: reported messages get a fast-tier classification (category, severity hint) queued for the channel admin, batched through BatchDispatcher when volume allows.
- "Catch me up": a member can request a summary of unread messages in a channel (fast tier, lean DTO of messages, ai_cache keyed on channel + message range).
- Broadcast bridge: M7 broadcasts can optionally cross-post into the General channel as a pinned system message.
All three degrade to designed disabled states without an API key.

## A3. Data model (all `[T]` tenant-scoped, playbook Section 4 law applies)

`channels` (type, name, building_id nullable, settings json, created_by, status), `channel_members` (channel_id, user_id, role, joined_via: auto|manual, muted_until, notify_level, last_read_message_id), `messages` (channel_id, sender_user_id, body, reply_to_id, kind: user|system, edited_at, deleted_at, pinned_at), `message_attachments` (message_id, path, mime, bytes, meta json), `message_mentions` (message_id, mentioned_user_id nullable, is_everyone bool), `message_reactions` (message_id, user_id, emoji; unique per trio), `message_reports` (message_id, reporter_id, reason, ai_triage json, status, resolved_by). Indexes: `(channel_id, id)` for cursor pagination; `(channel_id, pinned_at)`; unique `(channel_id, user_id)` on members. Message counts land in a nightly rollup for the HQ engagement dashboard.

## A4. API surface (amend contract via docs/api/CHANGELOG.md, new file docs/api/messaging.md)

`GET /channels` (mine, with unread counts), `POST /channels` + member management (admin ops), `GET /channels/{id}/messages?cursor|after_id`, `POST /channels/{id}/messages` (Idempotency-Key honored; attachments by prior upload token), `PATCH /messages/{id}` (edit window enforced), `DELETE /messages/{id}`, `POST /messages/{id}/reactions` + `DELETE`, `POST /messages/{id}/report`, `POST /channels/{id}/read` (advance pointer), `GET /channels/{id}/members?search=` (mention autocomplete, co-members only), `POST /channels/{id}/mute`, `GET/PUT /me/notification-preferences` (extended with channel scopes), `POST /channels/{id}/catch-up` (AI summary, SSE optional). Websocket/polling event shapes documented alongside.

## A5. Security and abuse specifics (security-architect ratifies into SECURITY.md)

Membership-checked policies on every read and write (channel access is the object-level boundary; Q-wave must prove a non-member 403s on list, send, react, and attachment URLs); attachment signed URLs are short-TTL and membership-checked at issue time; per-user send throttles (invisible in normal chat, hostile to floods) plus slow mode; @everyone permission-gated and audited; mention autocomplete scoped to channel co-members; edit/delete windows server-enforced; moderator hard-deletes audited with reason; message content excluded from AI context except the explicit catch-up and report-triage flows, and excluded from logs per the AI redaction rules; NDPR export includes the user's own messages, and the anonymization flow replaces authorship on departure while preserving channel history integrity; estate-level retention setting (default 24 months) with a purge job.

## A6. Ownership, design, mobile, QA

- **B8 (new module-builder run):** owns `app/Modules/Messaging/**` and `resources/js/Pages/Messaging/**`. Ships schema, services, policies, API, web chat UI (resident web + console variant with moderation tools), notifications wiring, automation registrations, seeds (General + one building channel + a lively seeded conversation with mentions and reactions), Pest coverage including the abuse cases above.
- **D-Lead micro-order:** four new primitives in the design system: `MessageBubble` (glass, sent/received/system variants), `Composer` (attachment + mention popover), `ReactionBar`, `UnreadDivider`; motion: new-message slide-in 180ms, reaction bloom micro-animation; reduced-motion collapses both.
- **F4 (new flutter-builder run):** channel list with unread badges, chat screen (pagination, optimistic send, media via existing uploader, mention UI, reactions, reply swipe), mute and preference screens, polling/websocket per A2, offline: last 50 messages per channel cached read-only. Integration tests for send, mention notify, and non-member denial.
- **QA:** golden journey 15: manager posts in General with @everyone (permitted), a resident replies mentioning another resident, the mentioned resident receives in-app + email with a working deep link, a reaction triggers a coalesced notification, a non-member is denied everywhere, and a closed occupancy loses channel access while history survives. Q4 adds the messaging abuse pass (enumeration, flood, attachment URL sharing, edit-window bypass).

## A7. Injection Prompt (for the running orchestrator session)

```
Scope addition, Addendum A: read docs/ADDENDUM_A.md fully. It defines module M14 (Community Messaging) and is now part of the playbook. Integrate it into the live program as follows, adapting to whichever phase we are in:
1. Record the scope change in docs/DECISIONS.md (including the DM deferral). Amend the API contract: write docs/api/messaging.md per A4 and log the amendment in docs/api/CHANGELOG.md.
2. Run the security-architect (foreground) with A5 as its brief scope: it appends the messaging requirements to docs/SECURITY.md and writes docs/qa/checklists/messaging.md. Resolve any S1/S2 contract findings before building.
3. Write docs/BUILD_ORDERS/B8.md (full A2, A3, A4 plus the security checklist) and docs/BUILD_ORDERS/F4.md (A6 mobile scope plus the contract), and a D-Lead micro-order for the four primitives.
4. Sequence by current phase: if the Phase 3 build wave is still running, dispatch the D-Lead micro-order now and spawn B8 into the wave; if Phase 3 is complete, run D-Lead micro-order then B8 as a fresh module-builder (background), integrate, then run F4; if we are in or past Phase 5, do the same and then re-open a targeted QA pass. In all cases F4 starts only after B8's endpoints are live against seeds.
5. Extend Section 12: add golden journey 15 and the Q4 messaging abuse pass from A6. Have the relevant Q agents cover the new surface (Q1 isolation and policies to 100% of the new endpoints, Q2 web journey, Q3 mobile journey, Q4 abuse pass) and run the fix loops to the same release bar.
6. Migrations are additive; run the full suite, update docs/SEED_LOGINS.md if seeds add actors, append STATE.md, and commit as "addendum-a: community messaging" at each gate.
Constraints unchanged: tenancy law, ownership matrix (B8 and F4 paths are exclusive as defined in A6), notification stack reuse per playbook 2.11, token economy for the AI hooks, no em dashes anywhere.
```
