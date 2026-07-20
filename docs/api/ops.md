# M6 Operations (API contract)

Owner: B4. Follows docs/api/CONVENTIONS.md exactly. Paths relative to `/api/v1`.
Money is integer kobo. Tenant-scoped; `X-Estate-Id` required on every call.

## 1. Scope

Maintenance tickets (create with photos via upload tokens, list/filter, detail
with comments, assign, status transitions, SLA data, resident rating on close),
asset registry CRUD with service history, preventive maintenance schedules,
staff profiles with shift rosters and QR/geofence clock-in and attendance
reports, vendor registry with document expiry alerts, incident and SOS logs
(the SOS raise action lives in docs/api/access.md at the Gate Station and panic
button; this module owns the list, detail, and lifecycle), and muster check-in
mode for high-rise evacuation drills.

## 2. Endpoints

### Tickets

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /tickets | Bearer | TicketPolicy@viewAny | throttle.default | Filters: status, category, priority, assignee, unit_id |
| POST | /tickets | Bearer | TicketPolicy@create | throttle.default | Photos by upload_token[]; triage queued |
| GET | /tickets/{id} | Bearer | TicketPolicy@view | throttle.default | Detail + comments + SLA + assignments |
| GET | /me/tickets | Bearer | TicketPolicy@viewOwn | throttle.default | Resident, own tickets only |
| POST | /tickets/{id}/comments | Bearer | TicketPolicy@comment | throttle.default | Body + optional upload_token[] |
| POST | /tickets/{id}/assign | Bearer | TicketPolicy@assign | throttle.default | staff_id or vendor_id |
| POST | /tickets/{id}/status | Bearer | TicketPolicy@transition | throttle.default | open->in_progress->resolved->closed |
| POST | /tickets/{id}/rating | Bearer | TicketPolicy@rate | throttle.default | Resident, on close: stars 1 to 5 + note |

### Assets and maintenance

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /assets | Bearer | AssetPolicy@viewAny | throttle.default | lifts, gensets, pumps, fire, HVAC |
| POST | /assets | Bearer | AssetPolicy@create | throttle.default | serial, warranty, location |
| GET | /assets/{id} | Bearer | AssetPolicy@view | throttle.default | Detail + service history |
| PATCH | /assets/{id} | Bearer | AssetPolicy@update | throttle.default | |
| DELETE | /assets/{id} | Bearer | AssetPolicy@delete | throttle.default | Soft delete |
| GET | /assets/{id}/services | Bearer | AssetPolicy@view | throttle.default | Service history list |
| POST | /assets/{id}/services | Bearer | AssetPolicy@service | throttle.default | Log a service event |
| GET | /maintenance-schedules | Bearer | MaintenanceSchedulePolicy@viewAny | throttle.default | Preventive schedules |
| POST | /maintenance-schedules | Bearer | MaintenanceSchedulePolicy@create | throttle.default | asset_id, cadence, next_due_at |
| PATCH | /maintenance-schedules/{id} | Bearer | MaintenanceSchedulePolicy@update | throttle.default | |

### Staff, shifts, attendance

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /staff | Bearer | StaffProfilePolicy@viewAny | throttle.default | Staff profiles |
| POST | /staff | Bearer | StaffProfilePolicy@create | throttle.default | |
| GET | /staff/{id} | Bearer | StaffProfilePolicy@view | throttle.default | Profile + roster + attendance |
| PATCH | /staff/{id} | Bearer | StaffProfilePolicy@update | throttle.default | |
| GET | /shifts | Bearer | ShiftPolicy@viewAny | throttle.default | Roster; `?from&to&staff_id` |
| POST | /shifts | Bearer | ShiftPolicy@create | throttle.default | Assign roster slot |
| POST | /shifts/{id}/clock-in | Bearer | AttendancePolicy@clock | throttle.default | QR token + geofence lat/lng |
| POST | /shifts/{id}/clock-out | Bearer | AttendancePolicy@clock | throttle.default | geofence lat/lng |
| GET | /attendance/reports | Bearer | AttendancePolicy@report | throttle.default | `?from&to&staff_id`, `?format=csv` |

### Vendors

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /vendors | Bearer | VendorPolicy@viewAny | throttle.default | Filters: category, doc_status |
| POST | /vendors | Bearer | VendorPolicy@create | throttle.default | |
| GET | /vendors/{id} | Bearer | VendorPolicy@view | throttle.default | Detail + documents |
| PATCH | /vendors/{id} | Bearer | VendorPolicy@update | throttle.default | |
| POST | /vendors/{id}/documents | Bearer | VendorPolicy@addDocument | throttle.default | upload_token, expires_at |
| GET | /vendors/{id}/documents | Bearer | VendorPolicy@view | throttle.default | Expiry status per doc |

### Incidents, SOS, muster

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /incidents | Bearer | IncidentPolicy@viewAny | throttle.default | Incident log |
| POST | /incidents | Bearer | IncidentPolicy@create | throttle.default | Manual log entry + photos |
| GET | /incidents/{id} | Bearer | IncidentPolicy@view | throttle.default | Detail + linked SOS |
| GET | /sos | Bearer | SosPolicy@viewAny | throttle.default | SOS alert list (raise: see access.md) |
| GET | /sos/{id} | Bearer | SosPolicy@view | throttle.default | Alert detail + response trail |
| POST | /sos/{id}/acknowledge | Bearer | SosPolicy@acknowledge | throttle.default | Security marks responding |
| POST | /sos/{id}/resolve | Bearer | SosPolicy@resolve | throttle.default | Close with outcome note |
| POST | /muster/start | Bearer | MusterPolicy@start | throttle.default | Begin evacuation drill/mode |
| GET | /muster/{id} | Bearer | MusterPolicy@view | throttle.default | Live check-in roll, safe/unaccounted |
| POST | /muster/{id}/check-in | Bearer | MusterPolicy@checkIn | throttle.default | QR or manual mark person safe |
| POST | /muster/{id}/end | Bearer | MusterPolicy@end | throttle.default | Close muster, report |

The SOS raise endpoint (resident panic + Gate Station panic) is documented in
docs/api/access.md; when it fires it creates an `sos_alerts` row read here, so
the two modules share the `sos.raised` event and the alert tree.

## 3. Examples

### POST /tickets

Photos are attached by prior upload tokens (CONVENTIONS File uploads):

```json
{
  "data": {
    "category": "plumbing",
    "priority": "high",
    "title": "Burst pipe in kitchen",
    "description": "Water pooling under the sink since morning.",
    "unit_id": 312,
    "photos": ["utok_a1...", "utok_b2..."]
  }
}
```

Response 201:

```json
{
  "data": {
    "id": 8801,
    "status": "open",
    "category": "plumbing",
    "priority": "high",
    "sla": { "respond_by": "2026-07-20T12:00:00Z", "resolve_by": "2026-07-21T09:00:00Z", "breached": false },
    "triage": { "ai_enabled": true, "status": "queued" }
  }
}
```

When AI is enabled the Ticket Triage classifier runs (category, priority,
likely asset, suggested assignee, emergency flag). With no key, `triage.ai_enabled`
is false and staff triage manually. Emergencies (water/fire/lift with a person
inside) also fire an `sos.raised` cross-link.

### POST /tickets/{id}/status

```json
{ "data": { "to": "resolved", "note": "Replaced the feed valve." } }
```

Illegal transitions return `409 conflict`. Closing a ticket opens the resident
rating window; `POST /tickets/{id}/rating` is accepted only in `closed` state
and only from the reporting resident.

### POST /shifts/{id}/clock-in (QR + geofence)

```json
{ "data": { "qr_token": "shiftqr_7d...", "lat": 6.4281, "lng": 3.4219 } }
```

Response 201:

```json
{ "data": { "attendance_id": 6602, "clocked_in_at": "2026-07-20T06:02:00Z", "geofence_ok": true } }
```

A point outside the estate geofence returns `422 validation_failed` with
`fields.geofence: "outside_perimeter"`; the roster still records the attempt for
the attendance report.

### GET /muster/{id}

```json
{
  "data": {
    "id": 12,
    "status": "active",
    "started_at": "2026-07-20T10:00:00Z",
    "counts": { "expected": 480, "safe": 462, "unaccounted": 18 },
    "unaccounted": [ { "unit_id": 401, "name": "Ada O." } ]
  }
}
```

## 4. Automation Core events

- `TicketCreated`, `TicketAssigned`, `TicketClosed` (rating drives CSAT rollups)
- `AssetServiceDue` (scheduler): auto-ticket to facility with asset history
- `VendorDocumentExpiring` (fired at 30/7/1 days): manager alert
- `sos.raised` (shared with access.md): alert tree, gate flash, security phones,
  incident log entry
- `IncidentLogged`, `MusterStarted`, `MusterEnded`

Stock automations consumed: `asset.service_due -> auto-ticket`,
`vendor.document_expiring -> manager alert at 30/7/1`, `sos.raised -> alert tree`.

## 5. Realtime events

On `estate.{estate_id}` (console) when `realtime.enabled`:

- `ticket.created`, `ticket.assigned`, `ticket.sla_breached`
- `sos.raised` (Gate Station flash + security console), `sos.acknowledged`
- `muster.check_in` (live roll updates)

Realtime disabled: console polls the SOS and ticket queues at 30s; the muster
screen polls its roll at 8s while active.

## 6. Security checklist

See docs/SECURITY.md Section 8A (authorization 8A.2, uploads 8A.4, audit 8A.6)
and docs/qa/checklists/ops.md. Ticket photos pass the upload pipeline,
staff/vendor object access is role-gated, clock-in verifies the geofence
server-side, SOS and muster actions are audited, and residents see only their
own tickets.
