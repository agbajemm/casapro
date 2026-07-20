# API Contract: Damage Deposits and Inspections (M11)

Owner: B5. Read docs/api/CONVENTIONS.md first. Paths relative to `/api/v1`.
Money is integer kobo. No em dashes anywhere.

## 1. Scope summary

A refundable caution-fee ledger per occupancy or booking: collect through the
M4 payment rails (idempotent), hold, deduct with itemized photo evidence, and
refund via a PaymentDriver transfer or a manual mark, with a full statement
rendered to both the host/estate side and the resident/stayer side. Move-in and
move-out inspections capture room-by-room photo sets with timestamps; the AI
Inspection Comparator (PLAYBOOK 7, feature 6) attaches its structured findings as
evidence, and the whole surface degrades to the manual path when no AI key is
present. A dispute notes thread hangs off each deposit.

Cross-references: payment collection and refund transfers (docs/api/billing.md,
M4 rails and PaymentDriver), booking source (docs/api/shortlet.md), occupancy
source (docs/api/identity.md), inspection photo uploads (SECURITY.md pipeline,
EXIF timestamps preserved for inspections).

## 2. Endpoints

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | `/deposits` | Bearer | DepositPolicy@viewAny | throttle.default | Filter `?occupancy=&booking=&status=`; owner/resident see own only |
| POST | `/deposits` | Bearer | DepositPolicy@create | throttle.default | Open a deposit against an occupancy or booking; sets `required_kobo` |
| GET | `/deposits/{deposit}` | Bearer | DepositPolicy@view | throttle.default | Full ledger + statement |
| POST | `/deposits/{deposit}/collect` | Bearer, IDEMPOTENT | DepositPolicy@collect | throttle.payments | Charges via M4 rails; returns a payment reference or checkout link |
| POST | `/deposits/{deposit}/hold` | Bearer | DepositPolicy@hold | throttle.default | Moves `collected -> held` once funds settle (webhook or manual) |
| POST | `/deposits/{deposit}/deductions` | Bearer, IDEMPOTENT | DeductionPolicy@create | throttle.default | Itemized deduction with photo evidence upload tokens. A double-submit under the same `Idempotency-Key` returns the original deduction, never two |
| DELETE | `/deposits/{deposit}/deductions/{deduction}` | Bearer | DeductionPolicy@delete | throttle.default | Only while deposit is `held` (not yet refunded) |
| POST | `/deposits/{deposit}/refund` | Bearer, IDEMPOTENT | RefundPolicy@create | throttle.payments | Transfer via PaymentDriver or `{method:"manual"}` mark; step-up required |
| GET | `/deposits/{deposit}/statement` | Bearer | DepositPolicy@view | throttle.default | Rendered statement, both-sides view |
| GET | `/deposits/{deposit}/disputes` | Bearer | DisputePolicy@view | throttle.default | Dispute notes thread |
| POST | `/deposits/{deposit}/disputes` | Bearer | DisputePolicy@create | throttle.default | Add a note (both sides can post) |
| GET | `/inspections` | Bearer | InspectionPolicy@viewAny | throttle.default | Filter `?occupancy=&booking=&kind=move_in\|move_out` |
| POST | `/inspections` | Bearer | InspectionPolicy@create | throttle.default | Open a move-in/move-out inspection |
| GET | `/inspections/{inspection}` | Bearer | InspectionPolicy@view | throttle.default | Rooms, photos, timestamps, attached report |
| POST | `/inspections/{inspection}/photos` | Bearer | InspectionPolicy@addPhotos | throttle.default | Room-by-room photo sets via upload tokens |
| POST | `/inspections/{inspection}/complete` | Bearer | InspectionPolicy@complete | throttle.default | Locks the set; timestamps become evidence-grade |
| POST | `/inspections/{inspection}/report` | Bearer | InspectionPolicy@requestReport | throttle.ai | Requests the AI comparison report (move-in vs move-out); degradable |

Refunds and deposit money movements sit behind an approval gate plus step-up
re-auth (SECURITY.md 8A). Manual refund marks are still audited and still require
step-up.

## 3. Request and response examples

### POST /deposits

```json
{ "booking_id": 5501, "required_kobo": 15000000, "currency": "NGN" }
```

Response `201`:

```json
{ "data": { "id": 900, "booking_id": 5501, "occupancy_id": null,
  "status": "pending", "required_kobo": 15000000, "collected_kobo": 0,
  "held_kobo": 0, "deducted_kobo": 0, "refundable_kobo": 0,
  "created_at": "2026-08-01T09:05:00Z" } }
```

### POST /deposits/{deposit}/collect (IDEMPOTENT)

```json
{ "method": "rails", "channel": "transfer" }
```

Response `200`:

```json
{ "data": { "deposit_id": 900, "status": "collecting",
  "payment_reference": "pay_dep_900_ab12",
  "checkout_url": "https://checkout.paystack.com/xxxx",
  "amount_kobo": 15000000 },
  "meta": { "idempotent_replay": false } }
```

Collection reuses the M4 rails (docs/api/billing.md). On the settlement webhook
the deposit auto-advances to `held` and fires `deposit.held`.

### POST /deposits/{deposit}/deductions

```json
{ "reason": "Broken glass table, living room",
  "amount_kobo": 4500000,
  "evidence_upload_tokens": ["u_dmg_01", "u_dmg_02"],
  "inspection_id": 3120 }
```

Response `201`:

```json
{ "data": { "id": 41, "deposit_id": 900, "reason": "Broken glass table, living room",
  "amount_kobo": 4500000, "evidence": [
    { "url": "https://.../signed/u_dmg_01", "kind": "photo" },
    { "url": "https://.../signed/u_dmg_02", "kind": "photo" } ],
  "created_by": 22, "created_at": "2026-08-07T13:00:00Z" },
  "meta": { "deposit": { "deducted_kobo": 4500000, "refundable_kobo": 10500000 } } }
```

### POST /deposits/{deposit}/refund (IDEMPOTENT, step-up)

```json
{ "method": "transfer", "payout_account_id": 55, "amount_kobo": 10500000,
  "note": "Balance after one deduction." }
```

Response `200`:

```json
{ "data": { "deposit_id": 900, "status": "refunded", "method": "transfer",
  "refund_reference": "rf_900_9x", "amount_kobo": 10500000,
  "refunded_at": "2026-08-08T10:00:00Z" },
  "meta": { "idempotent_replay": false } }
```

`{"method":"manual"}` marks the refund settled offline (no transfer);
`refund_reference` is null and `note` records how it was paid.

### GET /deposits/{deposit}/statement

```json
{ "data": { "deposit_id": 900, "required_kobo": 15000000,
  "collected_kobo": 15000000, "held_kobo": 15000000,
  "deductions": [ { "reason": "Broken glass table, living room",
    "amount_kobo": 4500000, "evidence_count": 2 } ],
  "deducted_kobo": 4500000, "refunded_kobo": 10500000, "balance_kobo": 0,
  "sides": { "estate_view": true, "resident_view": true },
  "timeline": [
    { "at": "2026-08-01T09:10:00Z", "event": "collected" },
    { "at": "2026-08-07T13:00:00Z", "event": "deduction_added" },
    { "at": "2026-08-08T10:00:00Z", "event": "refunded" } ] } }
```

The same statement object is served to both sides; policy scopes which deposits a
caller may open, not which fields appear (both parties see identical figures and
evidence, per fairness).

### POST /inspections + photos + report

`POST /inspections`:

```json
{ "booking_id": 5501, "kind": "move_out" }
```

`POST /inspections/{inspection}/photos`:

```json
{ "room": "living_room",
  "upload_tokens": ["u_ins_11", "u_ins_12"],
  "captured_at": "2026-08-07T12:40:00Z" }
```

`POST /inspections/{inspection}/report` (degradable) response when AI enabled,
`202`:

```json
{ "data": { "status": "queued", "report_id": 220,
  "message": "AI-assisted assessment queued, subject to manager confirmation." } }
```

When AI is disabled, `200` with the degraded shape (never an error):

```json
{ "data": { "status": "disabled",
  "message": "Connect CasaPro Intelligence to auto-compare inspections.",
  "manual_path": "Add deductions manually from the inspection photos." } }
```

### inspection_reports JSON structure

Stored on `inspection_reports.findings` (AI output, PLAYBOOK 7 feature 6):

```json
{ "report_id": 220, "move_in_inspection_id": 3119, "move_out_inspection_id": 3120,
  "generated_at": "2026-08-07T13:20:00Z", "model": "claude-sonnet-4-6",
  "label": "AI-assisted assessment, subject to manager confirmation",
  "findings": [
    { "room": "living_room", "item": "glass coffee table",
      "condition_change": "intact -> shattered top", "severity": "major",
      "confidence": 0.86,
      "evidence": { "move_in_photo": "u_mi_04", "move_out_photo": "u_ins_11" },
      "suggested_deduction_kobo": { "low": 3500000, "high": 5500000 } } ],
  "summary": "One major finding, two cosmetic. Rest consistent with move-in." }
```

Fields are degradable: with no AI key the `findings` array is empty and the
manager itemizes deductions by hand from the photo sets. `suggested_deduction`
is advisory only and never auto-applies to the ledger.

## 4. Automation Core events registered

- `deposit.opened`, `deposit.collected`, `deposit.held`
- `deposit.deduction_added`, `deposit.refunded`
- `inspection.opened`, `inspection.completed`
- `inspection.report_ready` (AI comparator output attached)
- `deposit.dispute_note_added`

Consumes `shortlet.checkout` (docs/api/shortlet.md) which fires the deposit
inspection prompt (stock automation, PLAYBOOK 7A).

## 5. Realtime events

- `estate.{estate_id}`: `deposit.deduction_added`, `deposit.refunded`,
  `inspection.report_ready` for the manager/accountant console.
- `estate.{estate_id}.user.{resident_id}`: deduction and refund updates and new
  dispute notes for the resident/stayer, mirroring the REST resource shape.

## 6. Security checklist

See docs/qa/checklists/deposits.md. Load-bearing items: refunds and payouts
behind approval gate + step-up re-auth; double-entry integrity so
collected = held = deducted + refunded + balance (property-tested, no negative
holds); evidence media on private disk with signed short-TTL URLs; inspection
timestamps and EXIF preserved (resident-upload GPS strip does not apply to
inspection evidence); idempotency keys on collect and refund; both-sides
statement exposes identical figures with policy scoping deciding access, not
field visibility; AI report always labeled assistive and never auto-mutates the
ledger; idempotency keys on collect, refund, and deduction create so a
double-submit cannot post two deductions and understate the refund.
