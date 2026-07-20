# M5 Utilities and Metering (API contract)

Owner: B2. Follows docs/api/CONVENTIONS.md exactly. Paths relative to `/api/v1`.
Money is integer kobo. Tenant-scoped; `X-Estate-Id` required on every call.

## 1. Scope

Meter registry per unit (power, water, diesel/gas share), manual reading create,
CSV reading import (two-step upload token), prepaid vending init via
`VendingDriver` (IDEMPOTENT) and vend history, consumption dashboard data,
low-balance alert thresholds, and Meter Snap photo submission (photo goes to the
fast-tier vision review queue; the endpoint degrades to a designed disabled
state when `ANTHROPIC_API_KEY` is absent).

## 2. Endpoints

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /meters | Bearer | MeterPolicy@viewAny | throttle.default | Filters: unit_id, type, status |
| POST | /meters | Bearer | MeterPolicy@create | throttle.default | type: power \| water \| diesel \| gas |
| GET | /meters/{id} | Bearer | MeterPolicy@view | throttle.default | Detail + last reading + balance |
| PATCH | /meters/{id} | Bearer | MeterPolicy@update | throttle.default | Label, status, tariff link |
| GET | /me/meters | Bearer | MeterPolicy@viewOwn | throttle.default | Resident, own units only |
| POST | /meters/{id}/readings | Bearer | MeterReadingPolicy@create | throttle.default | Manual reading; value + read_at |
| GET | /meters/{id}/readings | Bearer | MeterReadingPolicy@viewAny | throttle.default | Cursor list, descending read_at |
| POST | /meters/readings/import | Bearer | MeterReadingPolicy@import | throttle.default | Step 2: consumes upload_token, dry-run preview |
| POST | /meters/readings/import/commit | Bearer | MeterReadingPolicy@import | throttle.default | Commits a previewed import batch |
| POST | /meters/{id}/vend | Bearer | VendPolicy@create | throttle.payments | IDEMPOTENT. Prepaid vend via VendingDriver |
| GET | /meters/{id}/vends | Bearer | VendPolicy@viewAny | throttle.default | Vend history for a meter |
| GET | /me/vends | Bearer | VendPolicy@viewOwn | throttle.default | Resident vend history across own meters |
| GET | /utilities/consumption | Bearer | ConsumptionPolicy@view | throttle.default | Dashboard series; `?unit_id&type&from&to&granularity` |
| GET | /me/consumption | Bearer | ConsumptionPolicy@viewOwn | throttle.default | Resident dashboard, own units |
| GET | /meters/{id}/alert-threshold | Bearer | MeterPolicy@view | throttle.default | Low-balance threshold read |
| PUT | /meters/{id}/alert-threshold | Bearer | MeterPolicy@update | throttle.default | Set low_balance_kobo threshold |
| POST | /meters/{id}/snap | Bearer | MeterSnapPolicy@create | throttle.ai | Meter Snap; consumes upload_token, queues vision review |
| GET | /meters/snaps/{id} | Bearer | MeterSnapPolicy@view | throttle.default | Review status + extracted reading + confidence |

CSV import is two-step per CONVENTIONS Section (File uploads): the client first
`POST /uploads` (scope `meter_readings`) to get an `upload_token`, then calls
`/meters/readings/import` with that token for a dry-run preview, then
`/meters/readings/import/commit` to persist.

## 3. Examples

### POST /meters/{id}/readings (manual)

```json
{ "data": { "value": 4821.5, "read_at": "2026-07-20T08:00:00Z", "source": "manual" } }
```

Response 201:

```json
{
  "data": {
    "id": 99001,
    "meter_id": 512,
    "value": 4821.5,
    "consumption": 132.0,
    "read_at": "2026-07-20T08:00:00Z",
    "source": "manual"
  }
}
```

`consumption` is derived server-side from the previous reading. A value below
the previous reading returns `422 validation_failed` unless `allow_rollover` is
set (meter replacement case).

### POST /meters/readings/import (preview)

Request references the prior upload:

```json
{ "data": { "upload_token": "utok_7f3a...", "type": "power" } }
```

Response 200 (dry run, nothing persisted):

```json
{
  "data": {
    "batch_token": "imp_2c9d...",
    "rows_total": 240,
    "rows_valid": 238,
    "rows_rejected": [
      { "row": 41, "reason": "unknown meter serial 0xAB12" },
      { "row": 88, "reason": "value below last reading" }
    ]
  }
}
```

`POST /meters/readings/import/commit` with `{ "data": { "batch_token": "imp_2c9d..." } }`
persists the 238 valid rows and returns the created count.

### POST /meters/{id}/vend (IDEMPOTENT)

Headers include `Idempotency-Key`. Prepaid vend rides the M4 money rails; the
`amount` is in kobo and charged through the same `PaymentDriver` checkout, so a
vend either returns a completed token or a pending `authorization_url`.

```json
{ "data": { "amount": 5000000, "channel": "wallet" } }
```

Response 201:

```json
{
  "data": {
    "vend_id": 30011,
    "meter_id": 512,
    "amount": 5000000,
    "units": 210.4,
    "token": "1234-5678-9012-3456-7890",
    "status": "completed"
  },
  "meta": { "idempotent_replay": false }
}
```

`channel` is `wallet`, `card`, or `transfer`. `token` is the STS vend token from
the driver; the `FakeDriver` returns a deterministic token in dev.

### GET /utilities/consumption

```json
{
  "data": {
    "unit_id": 312,
    "type": "power",
    "granularity": "day",
    "series": [
      { "at": "2026-07-18", "consumption": 42.1, "cost": 999000 },
      { "at": "2026-07-19", "consumption": 51.7, "cost": 1226000 }
    ],
    "current_balance": 1800000,
    "forecast": { "runs_out_at": "2026-07-24", "confidence": 0.72, "ai_generated": true }
  }
}
```

`forecast` is present only when AI is enabled; otherwise the field is omitted
and the client renders the plain balance without the "token finishes Thursday"
line.

### POST /meters/{id}/snap (Meter Snap, degradable)

Consumes an `upload_token` for the meter photo. When AI is enabled the photo is
downscaled by the `ImagePipeline` and sent to the fast vision tier; high
confidence auto-creates the reading, low confidence routes to the review queue.

```json
{ "data": { "upload_token": "utok_meter_9a2b..." } }
```

Response 202 (AI enabled):

```json
{ "data": { "snap_id": 44012, "status": "queued", "ai_enabled": true } }
```

Response 200 (AI disabled, degraded state):

```json
{ "data": { "status": "ai_disabled", "message": "Meter Snap needs CasaPro Intelligence. Enter the reading manually for now.", "fallback": "POST /meters/{id}/readings" } }
```

Clients render this as the designed "Connect CasaPro Intelligence" state, not an
error toast, and fall back to `POST /meters/{id}/readings`.

## 4. Automation Core events

- `ReadingRecorded` (payload: meter_id, value, consumption, source)
- `MeterLowBalance` (fired when balance crosses the threshold): triggers the
  resident nudge with a vend deep link
- `VendCompleted` (payload: vend_id, meter_id, amount, units)
- `MeterSnapReviewed` (vision outcome: auto-applied or routed to queue)

Stock automation consumed: `meter.low_balance -> resident nudge with vend link`.

## 5. Realtime events

On `estate.{estate_id}.user.{user_id}` when `realtime.enabled`:

- `meter.low_balance` (resident nudge)
- `vend.completed` (token ready)
- `meter_snap.reviewed` (review queue outcome for staff on `estate.{estate_id}`)

Realtime disabled: badge/notification poll at 30s.

## 6. Security checklist

See docs/SECURITY.md Section 8A (uploads pipeline 8A.4, money 8A.7, AI 8A.9)
and docs/qa/checklists/utilities.md. Vends are IDEMPOTENT and server-priced,
Meter Snap uploads pass the MIME-sniff/re-encode/EXIF pipeline before any API
call, and consumption reads enforce object-level unit ownership for residents.
