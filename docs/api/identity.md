# M1 Identity, Units and Occupancy

Owner: B1. Module: `app/Modules/Identity`. Paths relative to `/api/v1`. Tenant
endpoints require `X-Estate-Id`; the server verifies active membership (403
otherwise) and binds TenantContext (CONVENTIONS.md, PLAYBOOK Section 4).

## 1. Scope

M1 is the relationship spine `estates -> buildings -> units ->
unit_occupancies -> users` (PLAYBOOK 5). It owns:

- Buildings CRUD and units CRUD (block/floor/label/type/sqm).
- `unit_occupancies` lifecycle: create, list per unit and per person, close with
  a clearance checklist (debts settled, access media returned, deposit
  reconciled). Occupancies close, never delete: full history is preserved.
- Move-in and move-out flows (`move_flows` checklist progression).
- Resident invitations: create, resend, revoke. Completion is public via
  `POST /auth/register-invite` (owned by Core, see core.md).
- Household members and domestic staff registered under a primary resident.
- Audit log read endpoints (admin).

Closing an occupancy is the trigger that revokes access codes, badges, and WiFi
visibility downstream (M2, M3, M9). Money in this file (`rent_amount`) is
integer kobo.

## 2. Endpoints

All are tenant-scoped (`X-Estate-Id`) unless marked otherwise.

### 2.1 Buildings and units

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /buildings | member | BuildingPolicy@viewAny | throttle.default | Cursor list. |
| POST | /buildings | admin/manager | BuildingPolicy@create | throttle.default | name, block, floors. |
| GET | /buildings/{building} | member | BuildingPolicy@view | throttle.default | Single. |
| PATCH | /buildings/{building} | admin/manager | BuildingPolicy@update | throttle.default | |
| DELETE | /buildings/{building} | admin | BuildingPolicy@delete | throttle.default | Soft delete, blocked if units exist. |
| GET | /units | member | UnitPolicy@viewAny | throttle.default | Filter `?building_id`, `?floor`, `?type`, `?status`. |
| POST | /units | admin/manager | UnitPolicy@create | throttle.default | building_id, block, floor, label, type, sqm. |
| GET | /units/{unit} | member | UnitPolicy@view | throttle.default | Includes active occupancy summary. |
| PATCH | /units/{unit} | admin/manager | UnitPolicy@update | throttle.default | |
| DELETE | /units/{unit} | admin | UnitPolicy@delete | throttle.default | Soft delete. |

### 2.2 Occupancies

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /units/{unit}/occupancies | admin/manager | OccupancyPolicy@create | throttle.default | Assign a person to a unit in a role. |
| GET | /units/{unit}/occupancies | member | OccupancyPolicy@viewAny | throttle.default | Per-unit history (`?status=active`). |
| GET | /people/{user}/occupancies | admin/manager | OccupancyPolicy@viewAny | throttle.default | Per-person history across units. |
| GET | /occupancies/{occupancy} | member | OccupancyPolicy@view | throttle.default | Single, with clearance state. |
| PATCH | /occupancies/{occupancy} | admin/manager | OccupancyPolicy@update | throttle.default | Edit rent record, role corrections. |
| POST | /occupancies/{occupancy}/close | admin/manager | OccupancyPolicy@close | throttle.default | Opens/finalizes clearance; closes when checklist passes. |

### 2.3 Move flows

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /occupancies/{occupancy}/move-flows | admin/manager | MoveFlowPolicy@create | throttle.default | Start a move_in or move_out flow. |
| GET | /move-flows/{flow} | member | MoveFlowPolicy@view | throttle.default | Checklist progression state. |
| POST | /move-flows/{flow}/steps/{step} | admin/manager/facility | MoveFlowPolicy@advance | throttle.default | Mark a checklist step done/failed. |

### 2.4 Invitations

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /invitations | admin/manager | InvitationPolicy@create | throttle.default | Invite a resident to an occupancy. |
| GET | /invitations | admin/manager | InvitationPolicy@viewAny | throttle.default | `?status=pending`. |
| POST | /invitations/{invitation}/resend | admin/manager | InvitationPolicy@resend | throttle.default | Re-send link + code. |
| POST | /invitations/{invitation}/revoke | admin/manager | InvitationPolicy@revoke | throttle.default | Invalidates the token. |

Completion is `POST /auth/register-invite` (core.md, PUBLIC NO-TENANT): the
public register call consumes the invitation token and creates/links the user.

### 2.5 Household members and domestic staff

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| POST | /occupancies/{occupancy}/members | primary resident | MemberPolicy@create | throttle.default | Register household_member or domestic_staff under a primary. |
| GET | /occupancies/{occupancy}/members | member | MemberPolicy@viewAny | throttle.default | Dependents of the primary occupancy. |
| DELETE | /occupancies/{occupancy}/members/{member} | primary resident | MemberPolicy@delete | throttle.default | Closes the dependent occupancy. |

A member/staff registration creates a linked child `unit_occupancies` row with
role `household_member` or `domestic_staff` and `parent_occupancy_id` set to the
primary. Object-level ownership: a resident can only manage members under their
own occupancy (PLAYBOOK 8A.2).

### 2.6 Audit log (admin read)

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /audit-logs | admin | AuditLogPolicy@viewAny | throttle.default | Filter `?subject_type`, `?actor_id`, `?from`, `?to`. |
| GET | /audit-logs/{log} | admin | AuditLogPolicy@view | throttle.default | Single row with hash-chain fields. |

### 2.7 Estate role grants (admin)

Spatie teams roles (`estate_admin`, `estate_manager`, `accountant`, `security`,
etc.) gate every module. Elevating or demoting a member is a step-up action
(PLAYBOOK 8A.1) and is audited.

| Method | Path | Auth | Policy | Throttle | Notes |
|---|---|---|---|---|---|
| GET | /estates/current/members/{user}/roles | admin/manager | EstateRolePolicy@viewAny | throttle.default | Roles a member holds in the current estate. |
| POST | /estates/current/members/{user}/roles | admin | EstateRolePolicy@grant | throttle.default | Step-up required. Audited. Grant a role. |
| DELETE | /estates/current/members/{user}/roles/{role} | admin | EstateRolePolicy@revoke | throttle.default | Step-up required. Audited. Revoke a role. |

Object-level rules: only an `estate_admin` may grant or revoke within their own
estate (tenant-scoped by `X-Estate-Id`); no one may self-escalate (a caller
cannot grant themselves a role they do not already administer). Grants and
revokes write `audit_logs` rows and require a fresh step-up window, or return
`403 forbidden` with `fields.step_up: "required"`.

## 3. Request/response examples

### 3.1 POST /units

Request:

```json
{ "building_id": 7, "block": "B", "floor": 12, "label": "B-1204", "type": "3_bed", "sqm": 142 }
```

Response `201`:

```json
{
  "data": {
    "id": 5031, "building_id": 7, "block": "B", "floor": 12, "label": "B-1204",
    "type": "3_bed", "sqm": 142, "status": "vacant", "active_occupancy": null,
    "created_at": "2026-07-20T14:00:00Z"
  }
}
```

### 3.2 POST /units/{unit}/occupancies

Request:

```json
{
  "user_id": 1187,
  "role": "tenant",
  "starts_at": "2026-08-01T00:00:00Z",
  "rent_amount": 480000000,
  "rent_due_day": 1,
  "rent_frequency": "annual"
}
```

`rent_amount` is kobo (NGN 4,800,000). Response `201`:

```json
{
  "data": {
    "id": 90210, "unit_id": 5031, "user_id": 1187, "role": "tenant",
    "status": "active", "starts_at": "2026-08-01T00:00:00Z", "ends_at": null,
    "rent_amount": 480000000, "rent_due_day": 1, "rent_frequency": "annual",
    "parent_occupancy_id": null
  }
}
```

Set membership without a linked user via `{ "invite": { "email": "...", "name": "..." } }`
which creates a pending invitation instead of requiring an existing `user_id`.

### 3.3 POST /occupancies/{occupancy}/close (clearance checklist)

Request:

```json
{ "reason": "lease_end", "effective_at": "2026-07-31T23:59:59Z" }
```

Response `200` when checklist is incomplete (`409 conflict` semantics are used
only if a hard blocker fails; here the flow stays open):

```json
{
  "data": {
    "id": 90210,
    "status": "closing",
    "clearance": {
      "debts_settled": { "state": "blocked", "detail": "Outstanding 120,000.00" },
      "access_media_returned": { "state": "pending" },
      "deposit_reconciled": { "state": "pending" }
    },
    "closes_when": "all clearance items pass"
  }
}
```

When every clearance item reaches `passed`, a subsequent close returns
`status: "closed"` with `ends_at` stamped, and fires `occupancy.closed`.

### 3.4 POST /move-flows/{flow}/steps/{step}

Request:

```json
{ "state": "done", "note": "Access cards 2 of 2 returned", "photo_upload_token": "upl_9x..." }
```

Response `200`:

```json
{
  "data": {
    "flow_id": 3320, "type": "move_out",
    "steps": [
      { "key": "keys_returned", "state": "done" },
      { "key": "meter_final_read", "state": "pending" },
      { "key": "deposit_reconciled", "state": "pending" }
    ],
    "progress": 0.33
  }
}
```

### 3.5 POST /invitations

Request:

```json
{ "occupancy_id": 90210, "email": "newtenant@example.com", "name": "Tunde Bello", "role": "tenant" }
```

Response `201`:

```json
{
  "data": {
    "id": 6001, "status": "pending", "email": "newtenant@example.com",
    "role": "tenant", "expires_at": "2026-07-27T14:00:00Z",
    "link": "https://eko-pearl.casaproos.com/join?token=inv_…"
  }
}
```

The raw token is delivered by email only; the API returns the link shape but
never re-exposes the token on subsequent GETs.

### 3.6 POST /occupancies/{occupancy}/members

Request:

```json
{ "role": "domestic_staff", "name": "Grace Udo", "phone": "+2348090000000", "relationship": "housekeeper" }
```

Response `201`:

```json
{
  "data": {
    "id": 90455, "role": "domestic_staff", "parent_occupancy_id": 90210,
    "name": "Grace Udo", "status": "active", "starts_at": "2026-07-20T14:00:00Z"
  }
}
```

### 3.7 GET /audit-logs

Response `200`:

```json
{
  "data": [
    { "id": 77120, "action": "occupancy.closed", "actor": { "id": 12, "name": "Estate Manager" },
      "subject_type": "unit_occupancy", "subject_id": 90210,
      "created_at": "2026-07-31T23:59:59Z", "row_hash": "sha256:…", "prev_hash": "sha256:…" }
  ],
  "meta": { "next_cursor": "…" }
}
```

### 3.8 POST /estates/current/members/{user}/roles (step-up)

Request (requires a fresh step-up window):

```json
{ "role": "accountant" }
```

Response `201`:

```json
{
  "data": {
    "user_id": 1187,
    "estate_id": 42,
    "roles": ["resident", "accountant"],
    "granted_by": 12,
    "granted_at": "2026-07-20T14:00:00Z"
  }
}
```

Missing step-up returns `403 forbidden`, `fields.step_up: "required"`. A caller
attempting to grant themselves a role they do not already administer returns
`403 forbidden`, `fields.role: "self_escalation_denied"`. Revoke is
`DELETE /estates/current/members/1187/roles/accountant`, also step-up gated and
audited.

## 4. Automation Core events registered

- `occupancy.created` (payload: occupancy_id, unit_id, user_id, role).
- `occupancy.closing` (payload: occupancy_id) opens the clearance checklist and
  the stock automation (PLAYBOOK 7A) that prompts access/badge/wifi revocation.
- `occupancy.closed` (payload: occupancy_id, ends_at) fires the actual
  revocation sweep: kills badges (M3), voids resident access codes (M2), and
  drops unit-scope WiFi visibility (M9).
- `move_flow.started` / `move_flow.completed` (payload: flow_id, type).
  `move_flow.completed` for a move_in triggers the provisioning stack
  (Connectivity Card, welcome pack).
- `invitation.created` / `invitation.accepted` (payload: invitation_id).
- `role.granted` / `role.revoked` (payload: estate_id, user_id, role, actor_id).
  Both are audit anchors and only fire from the step-up-gated role endpoints.

## 5. Realtime events

Console channel `estate.{estate_id}`:

- `occupancy.updated`: mirrors an occupancy resource; refreshes unit rosters and
  the move-flow board.
- `move_flow.updated`: checklist progression for live console boards.

No personal-channel events; residents see member/invitation changes via the
notification center (core.md).

## 6. Security checklist

See docs/SECURITY.md, `SECURITY_REVIEW_identity.md`. Key items: deny-by-default
policies on every action; object-level ownership so a resident touches only
their own occupancy and its members (IDOR kill); occupancies close, never
delete (history integrity); audit-chain rows on occupancy close, member
registration, and invitation revoke; invitation tokens single-use with expiry
and never re-exposed; tenant isolation asserted for every resource here by the
mandatory isolation suite (PLAYBOOK 4.7).
