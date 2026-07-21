# Deep-Link Route Registry (canonical)

One registry for every deep link across email, push (Addendum B payload
`route`), and the AI SSE `done.deep_link` field, so web and Flutter route
identically. SOURCE OF TRUTH: `App\Modules\Push\Support\PushTemplates` route
keys; this file mirrors them and any addition lands here plus a CHANGELOG row.
Format: `{key}` with `{params}`; clients map keys onto their routers
(go_router on Flutter, Inertia visits on web).

| Key | Params | Destination |
|---|---|---|
| access.code | code_id | Access code detail (resident) |
| access.gate_arrival | gate_log_id | Gate arrival context (resident) |
| access.delivery | delivery_id | Delivery detail (resident) / gate board context (M15) |
| money.invoice | invoice_id | Invoice detail |
| money.receipt | payment_id | Receipt view |
| money.checkout | invoice_id | Payment screen (AI money intents land here) |
| community.channel | channel_id, message_id? | M14 channel, scrolled to message |
| community.announcement | announcement_id | Announcement detail |
| community.poll | poll_id | Poll voting/results |
| operations.ticket | ticket_id | Ticket detail |
| amenity.reservation | reservation_id | Reservation detail |
| stay.welcome | booking_id | Stayer welcome pack |
| stay.deposit | deposit_id | Deposit statement |
| badge.mine | occupancy_id? | Badge wallet |
| wifi.card | credential_id? | Connectivity card |
| owner.report | report_id | Diaspora owner report |
| sos.alert | sos_id | SOS detail (console surfaces) |

Rules: keys are dot-namespaced by the Addendum B category map; params are ids
only (never PII); unknown keys route to the notification center as fallback.
Q-wave asserts PushTemplates and this table stay identical.
