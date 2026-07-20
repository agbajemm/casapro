# M8 Amenities and Reservations (API contract)

Owner: B4. Follows docs/api/CONVENTIONS.md exactly. Paths relative to `/api/v1`.
Money is integer kobo. Tenant-scoped; `X-Estate-Id` required on every call.

## 1. Scope

Amenity registry with booking rules (capacity, slot length, quiet hours, fees,
deposits), availability calendar, booking create (paid bookings ride the M4
checkout rails and are IDEMPOTENT), booking cancel and reschedule, QR check-in
at the amenity, conflict-prevention semantics (409 on overlap), usage reports,
and high-rise extras: lift booking for move-in/out and loading bay slots.

## 2. Endpoints

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /amenities | Bearer | AmenityPolicy@viewAny | throttle.default | pool, gym, tennis, hall, EV, spa, etc |
| POST | /amenities | Bearer | AmenityPolicy@create | throttle.default | Manager |
| GET | /amenities/{id} | Bearer | AmenityPolicy@view | throttle.default | Detail + rules |
| PATCH | /amenities/{id} | Bearer | AmenityPolicy@update | throttle.default | |
| GET | /amenities/{id}/rules | Bearer | AmenityRulePolicy@view | throttle.default | Capacity, slot length, quiet hours, fee, deposit |
| PUT | /amenities/{id}/rules | Bearer | AmenityRulePolicy@update | throttle.default | Manager |
| GET | /amenities/{id}/availability | Bearer | AmenityPolicy@view | throttle.default | Calendar; `?from&to`, slot states |
| GET | /reservations | Bearer | ReservationPolicy@viewAny | throttle.default | Console list; filters status, amenity, date |
| GET | /me/reservations | Bearer | ReservationPolicy@viewOwn | throttle.default | Resident, own bookings |
| POST | /amenities/{id}/bookings | Bearer | ReservationPolicy@create | throttle.payments | IDEMPOTENT. Paid bookings ride M4 checkout |
| GET | /reservations/{id} | Bearer | ReservationPolicy@view | throttle.default | Detail + payment + QR |
| POST | /reservations/{id}/cancel | Bearer | ReservationPolicy@cancel | throttle.default | Refund per rule; frees the slot |
| POST | /reservations/{id}/reschedule | Bearer | ReservationPolicy@reschedule | throttle.payments | IDEMPOTENT if fee delta moves money |
| POST | /reservations/{id}/check-in | Bearer | ReservationPolicy@checkIn | throttle.default | QR scan at the amenity |
| GET | /amenities/reports/usage | Bearer | AmenityPolicy@report | throttle.default | `?from&to&amenity_id`, `?format=csv` |
| GET | /lift-bookings | Bearer | LiftBookingPolicy@viewAny | throttle.default | High-rise move-in/out lift slots |
| POST | /lift-bookings | Bearer | LiftBookingPolicy@create | throttle.default | move_type, window; deposit optional |
| POST | /lift-bookings/{id}/cancel | Bearer | LiftBookingPolicy@cancel | throttle.default | |
| GET | /loading-bays | Bearer | LoadingBayPolicy@viewAny | throttle.default | Loading bay slot calendar |
| POST | /loading-bays | Bearer | LoadingBayPolicy@create | throttle.default | Reserve a bay slot |
| POST | /loading-bays/{id}/cancel | Bearer | LoadingBayPolicy@cancel | throttle.default | |

Lift bookings and loading bay slots reuse the same conflict-prevention and
availability semantics as amenities; they are separated so high-rise estates can
gate them behind estate type.

## 3. Examples

### GET /amenities/{id}/availability

```json
{
  "data": {
    "amenity_id": 21,
    "slot_length_minutes": 60,
    "quiet_hours": { "from": "22:00", "to": "06:00" },
    "slots": [
      { "starts_at": "2026-07-21T08:00:00Z", "ends_at": "2026-07-21T09:00:00Z", "capacity": 4, "booked": 2, "state": "open" },
      { "starts_at": "2026-07-21T09:00:00Z", "ends_at": "2026-07-21T10:00:00Z", "capacity": 4, "booked": 4, "state": "full" },
      { "starts_at": "2026-07-21T23:00:00Z", "ends_at": "2026-07-22T00:00:00Z", "capacity": 4, "booked": 0, "state": "quiet_hours" }
    ]
  }
}
```

Slot `state` is `open`, `full`, `quiet_hours`, or `closed`. Quiet-hours slots are
returned but not bookable.

### POST /amenities/{id}/bookings (IDEMPOTENT, conflict-safe)

Headers include `Idempotency-Key`. Paid bookings return a checkout the same shape
as M4 `/checkout`; free bookings confirm immediately.

```json
{ "data": { "starts_at": "2026-07-21T08:00:00Z", "party_size": 2 } }
```

Response 201 (free amenity):

```json
{
  "data": {
    "id": 7788,
    "amenity_id": 21,
    "status": "confirmed",
    "starts_at": "2026-07-21T08:00:00Z",
    "ends_at": "2026-07-21T09:00:00Z",
    "qr_token": "amqr_9c2f...",
    "payment": null
  },
  "meta": { "idempotent_replay": false }
}
```

Response 201 (paid amenity): `status: "pending_payment"`, `payment` carries
`{ payment_id, amount, authorization_url }` from the M4 `PaymentDriver`; the
booking confirms on `PaymentReceived`. A deposit (refundable) is collected on the
same rail and released on clean check-out.

Conflict semantics: a request for a slot at or over capacity, overlapping the
same resident's existing booking, or inside quiet hours returns `409 conflict`:

```json
{ "error": { "code": "conflict", "message": "That slot is fully booked. Pick another time." } }
```

Capacity is enforced with a row-level lock inside the reservation service so two
racing bookings cannot both take the last place; the loser gets the 409.

### POST /reservations/{id}/cancel

```json
{ "data": { "reason": "Change of plans" } }
```

Response 200:

```json
{ "data": { "id": 7788, "status": "cancelled", "refund": { "amount": 5000000, "status": "queued" } } }
```

Refund follows the amenity rule (full, partial by notice window, or none) and
rides the M4 IDEMPOTENT refund rail. Deposits are returned separately after
check-out reconciliation.

### POST /reservations/{id}/check-in

```json
{ "data": { "qr_token": "amqr_9c2f..." } }
```

Rejects an expired window or wrong amenity with `409 conflict`; records the
check-in for the usage report.

### POST /lift-bookings (high-rise)

```json
{ "data": { "move_type": "move_in", "unit_id": 401, "starts_at": "2026-07-25T09:00:00Z", "ends_at": "2026-07-25T12:00:00Z" } }
```

Overlaps on the shared lift return `409 conflict`. On confirmation the booking
can trigger the M1 move-in flow linkage through the automation event below.

## 4. Automation Core events

- `BookingConfirmed` (payload: reservation_id, amenity_id, unit_id, window):
  the stock provision stack keys off the shortlet variant; for amenities it
  drives the confirmation notification and calendar hold
- `BookingCancelled` (frees slot, triggers refund per rule)
- `BookingCheckedIn`
- `LiftBookingConfirmed`, `LoadingBaySlotReserved`

Stock automations consumed: `booking.confirmed -> provision + notify`,
`booking.checkout -> revocation sweep` (shared with M10 shortlet turnover).

## 5. Realtime events

On `estate.{estate_id}` and `estate.{estate_id}.user.{user_id}` when
`realtime.enabled`:

- `reservation.confirmed`, `reservation.cancelled` (calendar refresh)
- `amenity.slot_taken` (live availability so two residents do not race a slot)

Realtime disabled: the availability calendar refreshes on focus and polls at 30s;
the booking flow always re-checks capacity server-side at commit regardless of
the client's cached view.

## 6. Security checklist

See docs/SECURITY.md Section 8A (authorization 8A.2, money 8A.7, abuse 8A.8) and
docs/qa/checklists/amenities.md. Bookings are IDEMPOTENT and capacity is enforced
under lock, refunds ride the audited M4 rail, QR check-in tokens are single-window,
and residents can view and cancel only their own reservations.
