# M4 Billing and Collections (API contract)

Owner: B2. Follows docs/api/CONVENTIONS.md exactly. All paths are relative to
`/api/v1`. All money is integer kobo. Tenant-scoped unless marked NO-TENANT;
`X-Estate-Id` required on every tenant call.

## 1. Scope

Service charge plans (fixed per unit, per sqm, per unit-type), billing cycles
(monthly/quarterly/annual), invoice generation and listing, invoice detail with
line items, one-off levies with pledge tracking, virtual account per unit
(Paystack DVA, provision + read), card/transfer checkout via `PaymentDriver`,
the Paystack webhook receiver (reconciliation), payout account management
(create/list/update, step-up gated, encrypted account number, the destination
for deposit refunds), double-entry wallet reads,
arrears statements, penalty rule reads, receipt PDF export, rent reminder
records on occupancies, and the AI Collections dunning ladder (draft list plus
manager approve/send for levels 3 to 5). Payments and refunds are IDEMPOTENT.

## 2. Endpoints

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /billing/plans | Bearer | BillingPlanPolicy@viewAny | throttle.default | List plans (basis: fixed \| per_sqm \| per_unit_type) |
| POST | /billing/plans | Bearer | BillingPlanPolicy@create | throttle.default | accountant/admin |
| PATCH | /billing/plans/{id} | Bearer | BillingPlanPolicy@update | throttle.default | |
| GET | /billing/cycles | Bearer | BillingCyclePolicy@viewAny | throttle.default | List cycles |
| POST | /billing/cycles | Bearer | BillingCyclePolicy@create | throttle.default | frequency: monthly \| quarterly \| annual |
| POST | /billing/cycles/{id}/generate | Bearer | InvoicePolicy@generate | throttle.default | Queued fan-out of invoices; returns run id |
| GET | /invoices | Bearer | InvoicePolicy@viewAny | throttle.default | Filters: unit_id, status, cycle_id, overdue |
| GET | /invoices/{id} | Bearer | InvoicePolicy@view | throttle.default | Detail with `items[]` line items |
| GET | /invoices/{id}/receipt | Bearer | ReceiptPolicy@view | throttle.default | `?format=pdf` returns signed URL |
| GET | /me/invoices | Bearer | InvoicePolicy@viewOwn | throttle.default | Resident scope, own units only |
| GET | /levies | Bearer | LevyPolicy@viewAny | throttle.default | One-off levies list |
| POST | /levies | Bearer | LevyPolicy@create | throttle.default | Transformer fund, road repair, etc |
| GET | /levies/{id} | Bearer | LevyPolicy@view | throttle.default | Detail with pledge totals |
| POST | /levies/{id}/pledges | Bearer | PledgePolicy@create | throttle.default | Resident pledge; amount kobo |
| GET | /levies/{id}/pledges | Bearer | PledgePolicy@viewAny | throttle.default | Pledge tracking list |
| POST | /units/{unit}/virtual-account | Bearer | VirtualAccountPolicy@provision | throttle.payments | IDEMPOTENT. Provisions Paystack DVA |
| GET | /units/{unit}/virtual-account | Bearer | VirtualAccountPolicy@view | throttle.default | Read DVA details |
| POST | /checkout | Bearer | PaymentPolicy@checkout | throttle.payments | IDEMPOTENT. Card/transfer init via PaymentDriver |
| POST | /webhooks/paystack | PUBLIC NO-TENANT | none (signature) | throttle.payments | Signature-verified, deduped, reconciles |
| POST | /payments/{id}/refund | Bearer | PaymentPolicy@refund | throttle.payments | IDEMPOTENT. Step-up + approval gate |
| GET | /payout-accounts | Bearer | PayoutAccountPolicy@viewAny | throttle.default | List payout accounts the caller administers; account number masked |
| POST | /payout-accounts | Bearer | PayoutAccountPolicy@create | throttle.payments | IDEMPOTENT. Step-up + audited. Create a payout destination; account number encrypted-cast |
| GET | /payout-accounts/{id} | Bearer | PayoutAccountPolicy@view | throttle.default | Detail; account number masked |
| PATCH | /payout-accounts/{id} | Bearer | PayoutAccountPolicy@update | throttle.payments | Step-up + audited. Change bank/account destination; account number encrypted-cast |
| GET | /wallets/{unit} | Bearer | WalletPolicy@view | throttle.default | Balance (kobo) + holds |
| GET | /wallets/{unit}/entries | Bearer | WalletPolicy@viewEntries | throttle.default | Double-entry ledger read, cursor |
| GET | /units/{unit}/arrears | Bearer | InvoicePolicy@viewArrears | throttle.default | Arrears statement, `?format=pdf` |
| GET | /billing/penalty-rules | Bearer | PenaltyRulePolicy@viewAny | throttle.default | Read-only penalty rule config |
| GET | /occupancies/{id}/rent-reminder | Bearer | RentReminderPolicy@view | throttle.default | Rent record powering reminders |
| PUT | /occupancies/{id}/rent-reminder | Bearer | RentReminderPolicy@update | throttle.default | rent_amount kobo, due_day, frequency |
| GET | /dunning/drafts | Bearer | DunningPolicy@viewAny | throttle.default | AI draft list; filter tone_level |
| POST | /dunning/{id}/approve | Bearer | DunningPolicy@approve | throttle.default | Manager, step-up for levels 3 to 5 |
| POST | /dunning/{id}/send | Bearer | DunningPolicy@send | throttle.default | Advances `approved -> sent` under a row lock; audited. A replayed send is a no-op or `409 conflict`, never a double-send |
| GET | /billing/exports/invoices | Bearer | InvoicePolicy@export | throttle.default | `?format=csv\|pdf`, step-up on export |
| GET | /billing/exports/receipts | Bearer | ReceiptPolicy@export | throttle.default | `?format=csv\|pdf` batch, step-up |

Levels 1 to 2 of the dunning ladder auto-send via the Collections Agent
(estate setting); levels 3 to 5 require a manager approval here with step-up
re-auth per SECURITY.md Section 8A.1.

## 3. Examples

### POST /checkout (IDEMPOTENT)

Request headers include `Idempotency-Key: 9f1c...`.

```json
{
  "data": {
    "invoice_id": 4821,
    "channel": "card",
    "callback_url": "https://home.casaproos.com/pay/return"
  }
}
```

Response 201:

```json
{
  "data": {
    "payment_id": 90210,
    "reference": "cp_4821_a1b2",
    "amount": 15000000,
    "channel": "card",
    "authorization_url": "https://checkout.paystack.com/xyz",
    "status": "pending"
  },
  "meta": { "idempotent_replay": false }
}
```

A replay within 24h returns the same body with `meta.idempotent_replay: true`.
Amounts are computed server-side from the invoice; a client-sent amount is
ignored. `channel` is `card` or `transfer`; transfer returns the unit DVA.

### GET /invoices/{id}

```json
{
  "data": {
    "id": 4821,
    "unit_id": 312,
    "cycle_id": 77,
    "status": "overdue",
    "amount": 15000000,
    "balance": 15000000,
    "due_at": "2026-07-01T00:00:00Z",
    "items": [
      { "id": 1, "label": "Service charge Q3", "basis": "per_sqm", "quantity": 120, "unit_price": 100000, "amount": 12000000 },
      { "id": 2, "label": "Security levy", "basis": "fixed", "quantity": 1, "unit_price": 3000000, "amount": 3000000 }
    ]
  }
}
```

### GET /wallets/{unit}/entries (double-entry read)

```json
{
  "data": [
    { "id": 5501, "entry_type": "credit", "amount": 15000000, "reference": "payment:90210", "balance_after": 0, "posted_at": "2026-07-05T09:12:00Z" },
    { "id": 5500, "entry_type": "debit", "amount": 15000000, "reference": "invoice:4821", "balance_after": -15000000, "posted_at": "2026-07-01T00:00:00Z" }
  ],
  "meta": { "next_cursor": null, "per_page": 25 }
}
```

Wallet invariant (SECURITY.md): sum of entries equals balance, no negative
holds. Entries are read-only over the API; the ledger is written only by
services (payment reconciliation, invoice posting, refunds).

### POST /webhooks/paystack (PUBLIC, NO-TENANT)

No bearer token, no `X-Estate-Id`. The receiver verifies the `x-paystack-signature`
HMAC, rejects stale timestamps, dedupes by event id into `webhook_events`, then
matches the transaction to a payment/invoice, posts the wallet credit, issues
the receipt, recalculates arrears, and lifts any service block. Always responds
`200` after durable enqueue so Paystack does not retry a handled event.

```json
{ "data": { "received": true } }
```

### GET /units/{unit}/arrears

```json
{
  "data": {
    "unit_id": 312,
    "balance": 15000000,
    "oldest_due_at": "2026-04-01T00:00:00Z",
    "penalty_accrued": 750000,
    "invoices": [ { "id": 4821, "amount": 15000000, "balance": 15000000, "status": "overdue" } ]
  }
}
```

### POST /dunning/{id}/approve

Manager only. For `tone_level` 3 to 5 the request must carry a fresh step-up
(password or TOTP within 5 minutes) or returns `403 forbidden` with
`fields.step_up: "required"`.

```json
{ "data": { "id": 771, "status": "approved", "approved_by": 44, "tone_level": 4 } }
```

### POST /payout-accounts (step-up, audited)

Changing a payout destination redirects real money, so create and change are
step-up actions (SECURITY.md 8A.1) and audited. Request headers include a fresh
step-up window and `Idempotency-Key`:

```json
{ "scope": "unit", "unit_id": 312, "bank_code": "058", "account_number": "0123456789", "account_name": "A Obi" }
```

Response `201` (the stored account number is an encrypted cast and only a masked
form is ever returned, SECURITY.md 5):

```json
{
  "data": {
    "id": 55,
    "scope": "unit",
    "unit_id": 312,
    "bank_code": "058",
    "account_name": "A Obi",
    "account_number_mask": "******6789",
    "verified": true,
    "created_at": "2026-07-20T14:00:00Z"
  },
  "meta": { "idempotent_replay": false }
}
```

Object-level ownership: a payout account belongs to a unit or estate the caller
administers, and only that administrator may create, view, or change it. Missing
step-up on `POST` or `PATCH` returns `403 forbidden`, `fields.step_up:
"required"`. The `payout_account_id` consumed by a deposit refund
(docs/api/deposits.md) must reference an account the refunding caller
administers.

## 4. Automation Core events

Registered with the `AutomationDispatcher` (PLAYBOOK 7A):

- `InvoiceGenerated` (payload: invoice_id, unit_id, amount, due_at)
- `InvoiceOverdue` (fired by the overdue scheduler; drives the dunning ladder)
- `PaymentReceived` (payload: payment_id, invoice_id, amount): triggers receipt,
  arrears recalc, service-block lift, thank-you notification
- `RefundIssued` (payload: payment_id, amount, approver)
- `PayoutAccountCreated` / `PayoutAccountUpdated` (payload: payout_account_id,
  scope, actor). Both are audit anchors and only fire from the step-up-gated
  payout endpoints.
- `LevyCreated`, `PledgeRecorded`
- `WalletCredited` (internal, drives balance-derived automations)

Stock automations consumed here: `invoice.overdue -> dunning ladder`,
`payment.received -> receipt + arrears recalc + block lift + thank-you`.

## 5. Realtime events

On `estate.{estate_id}` (console) and `estate.{estate_id}.user.{user_id}`
(resident) when `realtime.enabled`:

- `payment.reconciled` (invoice moved to paid; console reconciliation view and
  the paying resident both receive it)
- `invoice.generated` (console badge count)
- `dunning.draft_ready` (console Approvals inbox)

When realtime is disabled, console polls arrears/reconciliation at 30s; residents
poll `/me/invoices` on screen focus. Reconciliation UI is exceptions-first
(SYNTHESIS 2.4): auto-matched payments collapse to a count, unmatched land in a
one-tap Match/Reject queue.

## 6. Security checklist

See docs/SECURITY.md Section 8A.7 (money and webhooks) and
docs/qa/checklists/billing.md. Every money mutation is IDEMPOTENT, amounts are
server-computed, refunds and payouts sit behind approval gates plus step-up,
the webhook is signature-verified and deduped, exports are step-up gated, and
the wallet double-entry invariant is property-tested.
