# API Contract: Diaspora Owner Suite (M12)

Owner: B5. Read docs/api/CONVENTIONS.md first. Paths relative to `/api/v1`.
Money is integer kobo. No em dashes anywhere.

## 1. Scope summary

The executive-grade owner surface. Per owned unit, a diaspora owner sees
occupancy status, service charge state, rent record, open tickets with photos,
and inspection reports, all read-only aggregations over existing modules. Each
month an AI-written Owner Report is issued (in-app and email, with parity), built
verdict-first: a one-line status, a KPI strip, a narrative, a needs_attention
block, and evidence links. A USD display toggle stamps the FX rate used per
report so figures never drift. Optional camera snapshot slots are upload-based
first (RTSP later). This is the dollar-revenue surface; it must feel like a
private-bank statement.

Cross-references: occupancy (docs/api/identity.md), service charge and rent
(docs/api/billing.md), tickets (docs/api/ops.md), inspection reports
(docs/api/deposits.md), the Owner Report writer (docs/api/ai.md, PLAYBOOK 7
feature 9). All amounts are kobo; USD is a display projection only.

## 2. Endpoints

Owner scope (tenant, Bearer; the caller must hold an active `owner` or
`diaspora_owner` occupancy on the unit).

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/owner/units` | Bearer | OwnerDashboardPolicy@viewAny | throttle.default | The caller's owned units with status rollups |
| GET | `/owner/units/{unit}/dashboard` | Bearer | OwnerDashboardPolicy@view | throttle.default | Full per-unit dashboard aggregation |
| GET | `/owner/units/{unit}/tickets` | Bearer | OwnerDashboardPolicy@view | throttle.default | Open tickets with photos (read-only mirror of M6) |
| GET | `/owner/units/{unit}/inspections` | Bearer | OwnerDashboardPolicy@view | throttle.default | Inspection reports for the unit (read-only) |
| GET | `/owner/units/{unit}/snapshots` | Bearer | OwnerSnapshotPolicy@view | throttle.default | Camera snapshot slots (upload-based) |
| GET | `/owner/reports` | Bearer | OwnerReportPolicy@viewAny | throttle.default | Monthly Owner Reports list, filter `?unit=` |
| GET | `/owner/reports/{report}` | Bearer | OwnerReportPolicy@view | throttle.default | Verdict-first report detail |
| GET | `/owner/reports/{report}?currency=usd` | Bearer | OwnerReportPolicy@view | throttle.default | USD projection using the rate stamped on the report |

Report generation is a scheduled server-side job (PLAYBOOK 7A scheduler
registry, owner reports as a batch workload per 7B); there is no client-triggered
generate endpoint in this phase. Snapshot uploads reuse the two-step upload flow
and are written by staff/manager tooling, not by the owner.

## 3. Request and response examples

### GET /owner/units/{unit}/dashboard

```json
{ "data": {
  "unit": { "id": 412, "label": "C-1204", "building": "Block C", "floor": 12 },
  "occupancy": { "status": "occupied", "role": "tenant",
    "occupant_name": "Ada Obi", "starts_at": "2026-01-01",
    "ends_at": "2026-12-31" },
  "service_charge": { "state": "current", "balance_kobo": 0,
    "next_due": "2026-08-01", "next_amount_kobo": 12000000 },
  "rent": { "amount_kobo": 4500000000, "frequency": "annual",
    "due_day": 1, "last_recorded_payment": "2026-01-03",
    "collected_via_casapro": false },
  "open_tickets": [ { "id": 3301, "title": "AC servicing",
    "priority": "normal", "status": "in_progress",
    "photo_count": 2, "opened_at": "2026-07-15T09:00:00Z" } ],
  "latest_inspection": { "id": 3120, "kind": "move_out",
    "completed_at": "2026-08-07T13:00:00Z", "report_id": 220 },
  "latest_report": { "id": 51, "period": "2026-07", "verdict": "green" } } }
```

All figures are kobo. `collected_via_casapro` distinguishes rent CasaPro collects
from rent it only tracks for reminders (M4 policy).

### GET /owner/reports (list)

```json
{ "data": [
  { "id": 51, "unit_id": 412, "period": "2026-07", "verdict": "green",
    "headline": "All settled, one minor ticket open.",
    "issued_at": "2026-08-01T06:00:00Z" },
  { "id": 44, "unit_id": 412, "period": "2026-06", "verdict": "amber",
    "headline": "Service charge 15 days overdue, now cleared.",
    "issued_at": "2026-07-01T06:00:00Z" } ],
  "meta": { "next_cursor": null, "per_page": 25 } }
```

### GET /owner/reports/{report} (verdict-first detail)

Structure follows SYNTHESIS 2.4 owner report inverted pyramid:

```json
{ "data": {
  "id": 51, "unit_id": 412, "period": "2026-07",
  "issued_at": "2026-08-01T06:00:00Z",
  "verdict": { "state": "green",
    "line": "Your unit is fully occupied, paid up, and well kept." },
  "kpi_strip": [
    { "label": "Occupancy", "value": "Occupied", "tone": "positive" },
    { "label": "Service charge", "value_kobo": 0, "display": "Paid",
      "tone": "positive" },
    { "label": "Rent status", "value": "Current", "tone": "positive" },
    { "label": "Open tickets", "value": 1, "tone": "neutral" } ],
  "narrative": "July was quiet. Ada remains in residence with rent current...",
  "needs_attention": [
    { "item": "AC servicing ticket open since 15 July",
      "severity": "low", "evidence_ref": "ticket:3301" } ],
  "evidence": [
    { "kind": "ticket", "id": 3301, "url": "/owner/units/412/tickets" },
    { "kind": "inspection", "id": 3120, "report_id": 220 },
    { "kind": "snapshot", "captured_at": "2026-07-28T17:00:00Z",
      "url": "https://.../signed/snap_412_0728.jpg" } ],
  "fx": { "base": "NGN", "quote": "USD", "rate": 1620.50,
    "rate_stamped_at": "2026-08-01T06:00:00Z" },
  "generated_by": "claude-opus-4-8",
  "label": "AI-written report",
  "delivery": { "in_app": true, "email": true, "parity": "identical" } } }
```

`needs_attention` is always present (empty array when nothing is wrong) so the
layout is identical every month. Evidence links are one tap away, never inlined
raw. When AI is disabled, the scheduled job emits a data-only fallback report:
`verdict.line` and `narrative` are template-composed from the raw aggregations
and `generated_by` is `"system"`; the structure and delivery are unchanged so the
UI does not branch.

### USD toggle (GET /owner/reports/{report}?currency=usd)

The rate is stamped on the report at issue time and never recomputed on read, so
a report opened months later shows the same USD it showed the day it was written.

```json
{ "data": { "id": 51, "currency": "USD",
  "fx": { "base": "NGN", "quote": "USD", "rate": 1620.50,
    "rate_stamped_at": "2026-08-01T06:00:00Z" },
  "kpi_strip": [
    { "label": "Service charge", "value_kobo": 0, "value_usd": "0.00",
      "display": "Paid" } ],
  "note": "USD figures use the rate stamped when this report was issued." } }
```

Projection rule: `usd = (kobo / 100) / rate`, computed for display only; the
canonical stored value stays kobo. USD appears only in this module (PLAYBOOK 1
currency rule).

### GET /owner/units/{unit}/snapshots

```json
{ "data": [
  { "id": 9, "slot": "lobby_entrance", "captured_at": "2026-07-28T17:00:00Z",
    "url": "https://.../signed/snap_412_0728.jpg", "source": "upload" } ],
  "meta": { "note": "Upload-based snapshots; RTSP live feed is a later phase." } }
```

## 4. Automation Core events registered

- `owner.report_issued` (per unit, per period; triggers email + in-app delivery)
- `owner.snapshot_added`
- `owner.report_needs_attention` (fired when the needs_attention block is
  non-empty, so estate-level rules can nudge a manager)

Owner Report generation runs on the scheduler (PLAYBOOK 7A) as a monthly batch
(7B), read-only over Billing, Ops, Identity, and Deposits.

## 5. Realtime events

- `estate.{estate_id}.user.{owner_id}`: `owner.report_issued` and
  `owner.snapshot_added`, mirroring the REST resource, so the owner web/app
  surface updates without a poll. Push (docs/api/push.md, Stay/Announcements
  categories as configured) carries the report-ready nudge, redaction-safe (no
  balances in the title or body).

## 6. Security checklist

See docs/qa/checklists/diaspora.md. Load-bearing items: object-level ownership so
an owner reads only units they hold an active occupancy on (IDOR is the primary
risk here); every endpoint is read-only aggregation with no write path into other
modules; snapshot and evidence media served via short-TTL signed URLs on a
private disk; USD is a display projection with the FX rate immutably stamped per
report; report content excludes third-party PII beyond the owner's entitlement;
email and in-app parity asserted so no channel leaks more than the other.
