# API Contract: CasaPro Intelligence (AI surface)

Owner: B6. Read docs/api/CONVENTIONS.md first (envelope, SSE format,
throttle.ai). Paths relative to `/api/v1`. Money is integer kobo. No em dashes
anywhere. PLAYBOOK Section 7 is the behavioral spec; this file is the wire
contract.

## 1. Scope summary

One module fronts every AI surface (PLAYBOOK 7, rule zero): the resident
Concierge, the Manager Copilot, and the public Tour concierge. Clients create a
conversation for a surface, list and read conversations, and send messages that
stream back as Server-Sent Events. Every AI endpoint is functional-degradable:
with no `ANTHROPIC_API_KEY` the surface returns a designed "Connect CasaPro
Intelligence" state (HTTP 200, `data.status: "disabled"`), never an error. Tools
execute server-side under the conversation user's own permissions; the model
cannot escalate, and money-moving intents return a deep link instead of moving
money. Per-estate budgets drive a degradation ladder that clients can read.

The public tour surface is contracted in docs/api/tours.md (session-tokened,
unauthenticated) and shares this SSE format and degraded shape; the endpoints
below are the authenticated (Bearer) concierge and manager_copilot surfaces.

## 2. Endpoints

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/ai/status` | Bearer | AiStatusPolicy@view | throttle.default | Per-estate: enabled, budget state, degradation tier |
| POST | `/ai/conversations` | Bearer | AiConversationPolicy@create | throttle.default | Body `{surface}`; surface in `concierge\|manager_copilot\|tour` |
| GET | `/ai/conversations` | Bearer | AiConversationPolicy@viewAny | throttle.default | The caller's own conversations, filter `?surface=` |
| GET | `/ai/conversations/{conversation}` | Bearer | AiConversationPolicy@view | throttle.default | Detail with message history and visible tool activity |
| POST | `/ai/conversations/{conversation}/messages` | Bearer | AiConversationPolicy@message | throttle.ai | SSE streamed reply (CONVENTIONS.md format) |

`manager_copilot` requires an estate management role (Policy enforces); a
resident creating that surface gets `403 forbidden`. `throttle.ai` applies to
message sends only; the lighter endpoints use `throttle.default`.

## 3. Request and response examples

### GET /ai/status

Enabled:

```json
{ "data": { "status": "enabled", "estate_id": 3,
  "budget": { "state": "ok", "used_tokens": 184000, "daily_limit_tokens": 2000000,
    "percent": 9.2 },
  "degradation": { "tier": "full",
    "notice": null,
    "surfaces": { "concierge": "core", "manager_copilot": "deep",
      "tour": "core" } } } }
```

Budget at 100 percent (degraded but still HTTP 200):

```json
{ "data": { "status": "enabled", "estate_id": 3,
  "budget": { "state": "exceeded", "used_tokens": 2010000,
    "daily_limit_tokens": 2000000, "percent": 100.5 },
  "degradation": { "tier": "budget_capped",
    "notice": "Daily AI budget reached. Chat is running in a lighter mode; heavy tasks resume tonight.",
    "surfaces": { "concierge": "fast", "manager_copilot": "deferred",
      "tour": "fast" } } } }
```

No API key configured (the disabled state, shared shape across every AI
endpoint), HTTP 200:

```json
{ "data": { "status": "disabled",
  "message": "Connect CasaPro Intelligence to enable AI features.",
  "cta": "Connect CasaPro Intelligence" } }
```

Degradation tiers: `full` (all surfaces at their configured model tier),
`budget_warning` (>=80 percent; HQ + admin alerted, no client behavior change),
`budget_capped` (100 percent; interactive surfaces drop to the fast tier with a
subtle notice, non-critical surfaces defer to the overnight batch per PLAYBOOK
7B), `disabled` (no key). Budget states: `ok`, `warning`, `exceeded`.

### POST /ai/conversations

```json
{ "surface": "concierge" }
```

Response `201`:

```json
{ "data": { "id": 6610, "surface": "concierge", "status": "active",
  "created_at": "2026-07-20T14:00:00Z" } }
```

When AI is disabled, `200` with the disabled shape above (creation is a no-op
that returns the degraded state, so the client renders the connect card instead
of a chat).

### GET /ai/conversations/{conversation}

```json
{ "data": { "id": 6610, "surface": "concierge", "status": "active",
  "messages": [
    { "id": "am_1", "role": "user", "text": "What is my balance?",
      "created_at": "2026-07-20T14:01:00Z" },
    { "id": "am_2", "role": "assistant",
      "text": "Your service charge is fully paid. Nothing is due.",
      "tools": [ { "name": "get_my_balance", "status": "done" } ],
      "created_at": "2026-07-20T14:01:04Z" } ] } }
```

### POST /ai/conversations/{conversation}/messages (SSE, throttle.ai)

Request:

```json
{ "content": "Create a one-day code for my electrician tomorrow." }
```

Reply streams as `text/event-stream` in the exact CONVENTIONS.md format:

```
event: delta
data: {"text": "Sure, minting a single-day access code"}

event: tool
data: {"name": "create_access_code", "status": "running"}

event: tool
data: {"name": "create_access_code", "status": "done"}

event: delta
data: {"text": " Here it is: 480912, valid tomorrow 08:00 to 20:00."}

event: done
data: {"usage": {"input_tokens": 1420, "output_tokens": 88}, "message_id": "am_5602"}
```

Money-moving intent returns a deep link, not an execution:

```
event: delta
data: {"text": "You owe 120,000 naira in service charge. I can take you straight to payment."}

event: tool
data: {"name": "get_my_balance", "status": "done"}

event: done
data: {"usage": {"input_tokens": 900, "output_tokens": 64}, "message_id": "am_5610", "deep_link": "/billing/invoices/8841/pay"}
```

The concierge never charges a card. `pay_invoice`-style intents resolve to a
`deep_link` on the terminal `done` event pointing at the payment screen (PLAYBOOK
7 feature 1). Errors use `event: error` with a canonical code, for example
`{"code": "throttled", "message": "Slow down a moment."}`.

## 4. Tool-call audit visibility rules

Tools run server-side through module Services under the conversation user's
permissions, tenant-scoped, schema-validated (PLAYBOOK 8A.9). Two audit layers,
different visibility:

- **`ai_actions` (server-side audit):** full record of every tool call (name,
  validated inputs, result summary, actor = the conversation user, timestamp,
  latency, tokens). This is NOT exposed to any client. It is readable only by HQ
  metering and estate audit tooling, and full PII is redacted from `ai_messages`
  logs.
- **What clients see:** only the tool NAME and a coarse STATUS
  (`running` -> `done`, or `error`) via the `event: tool` SSE frames and the
  `tools` array on a stored assistant message. Clients never see raw tool inputs,
  raw tool result payloads, or another user's data surfaced through a tool.

A tool the calling user is not permitted to run is simply never offered to the
model for that conversation (permission filtering happens at assembly time), so
there is no client-visible "denied tool" leak.

Object-scope re-check (normative, SEC-P2-14): every mutating tool
(`create_access_code`, `book_amenity`, `create_ticket`, and any future
credential- or reservation-minting tool) re-runs, server-side, the exact same
Policy and object-ownership check as its REST controller counterpart before it
executes. The model naming another unit, occupancy, or resource in its arguments
cannot widen scope: the tool mints or books only for the caller's own occupied
unit, exactly as the controller would, and a mismatch is refused server-side and
surfaced to the model as a tool error (SECURITY.md 12.3). Permission filtering at
assembly time and this per-call object re-check are independent layers; assembly
filtering is never the only gate.

## 5. Degraded and budget shapes (normative)

Every AI endpoint obeys these, so clients branch on `data.status` once:

- **Disabled (no key):** HTTP 200, `{ "data": { "status": "disabled",
  "message": "...", "cta": "Connect CasaPro Intelligence" } }`. Never a 4xx/5xx.
- **Budget exceeded:** endpoints still respond 200. `GET /ai/status` reports
  `budget.state: "exceeded"` and `degradation.tier: "budget_capped"`. Message
  sends still succeed but run on the fast tier with `meta.degraded: true` on the
  stored message; non-interactive surfaces return
  `{ "data": { "status": "deferred", "message": "Queued for the overnight batch." } }`.
- **Throttled:** the only genuine error path here, HTTP 429 with
  `{ "error": { "code": "throttled", ... } }` per CONVENTIONS.md, emitted mid-
  stream as `event: error` when it trips during a send.

## 6. Automation Core events registered

- `ai.conversation_started`
- `ai.message_completed` (usage recorded to `ai_usage_daily`, PLAYBOOK 7B)
- `ai.budget_warning` (80 percent; HQ + estate admin alert)
- `ai.budget_exceeded` (100 percent; degradation ladder engages)
- `ai.tool_executed` (internal, feeds `ai_actions`; not client-visible)

## 7. Realtime events

None dedicated. AI replies stream over SSE (chunked HTTP for Flutter, fetch
reader for web); there is no Reverb channel for AI. `GET /ai/status` is polled
for budget/degradation changes (or surfaced via the existing notification rail on
`ai.budget_*`).

## 8. Security checklist

See docs/qa/checklists/ai.md. Load-bearing items: only `app/Modules/AI` calls the
provider; every tool executes with the conversation user's permissions and cannot
escalate; each mutating tool re-runs the same Policy and object-ownership check
as its REST counterpart so a model-named unit cannot widen scope (SEC-P2-14);
tool inputs schema-validated server-side; model output is untrusted
text, sanitized before render, never executed; context excludes third-party PII
beyond the requesting user's entitlement; secrets and full PII redacted from
`ai_messages`; `ai_actions` inputs/results never exposed to clients; per-estate
spend caps enforced in `AiGate`; money-moving intents return deep links and never
execute a charge; degraded and budget states are HTTP 200 with `data.status`,
never errors; Q4 prompt-injection suite asserts no cross-unit balance reads, no
code minting for other units, and no context exfiltration.
