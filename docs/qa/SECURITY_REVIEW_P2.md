# Security Review, Phase 2: API Contract (SECURITY_REVIEW_P2)

Author: security-architect. Scope: the frozen `docs/api/*` contract plus
CONVENTIONS.md, reviewed against PLAYBOOK Section 8A and docs/SECURITY.md.
This is a finding-by-finding review of auth flows, per-endpoint authorization,
enumeration, throttles, data exposure, idempotency, and cross-module seams.

Severity scale:

- **S1** critical: as-specified, building it would expose money, PII, or access
  credentials across a trust boundary. Release-blocking; fix in the contract
  before the owning module is built.
- **S2** high: a control mandated by 8A is missing or defeatable. Resolve by a
  CHANGELOG amendment before build.
- **S3** medium: hardening / defense in depth; fix during build.
- **S4** low / observation: note it, no contract change strictly required.

Each finding gives: id, severity, file(s), description, and the required contract
change. Findings without a concrete change are labeled OBSERVATION.

Summary counts: S1 = 1, S2 = 7, S3 = 7, S4/observations = 5.

---

## S1

### SEC-P2-05 (S1) Stayer OTP token is not ability-scoped, so it can reach unit resident data
Files: `shortlet.md`, `core.md` (auth), `CONVENTIONS.md` (auth endpoints).

`shortlet.md` states the OTP token is "scoped to a single booking window" and the
stayer "can never enumerate other bookings or estate data," but the mechanism is
unspecified. `POST /auth/otp/verify` (core.md, CONVENTIONS.md) returns a generic
Sanctum token. A shortlet stayer holds a real `shortlet_guest` occupancy on the
unit, so `ResolveEstate` grants them tenant context. If the returned token carries
default abilities, that stayer could call unit-scoped resident endpoints:
`GET /documents?scope=unit` (the host's private tenancy agreement, receipts,
insurance), `GET /me/invoices` and unit wallet, `POST /access-codes` (mint gate
codes for the unit), `POST /wifi-credentials/{id}/reveal`, and `/ai/conversations`
concierge with access tools. That is cross-principal exposure of the owner's and
prior residents' data to a transient guest.

Required change: CONVENTIONS.md (auth section) and shortlet.md must specify that
stayer OTP tokens are minted with a restricted Sanctum ability set
(`stay:{booking_id}`, `me:badge`, `me:wifi` only) and that an `EnsureTokenAbilities`
middleware rejects any other route for a stayer token with `403 forbidden`,
independent of Policy detail (SECURITY.md 6.4). The `/stay/*` endpoints assert the
`stay:{booking_id}` ability matches the path booking. Q4 must prove a stayer token
403s on `/documents`, `/access-codes`, `/me/invoices`, wifi reveal, and `/ai/*`.

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

---

## S2

### SEC-P2-01 (S2) No TOTP enrollment or management endpoints exist
Files: `core.md` (auth and `/me`).

PLAYBOOK 8A.1 makes TOTP mandatory for `hq_admin`, `estate_admin`, `manager`,
`accountant` (enforced at first login) and optional for residents, with recovery
codes issued once. The contract has `POST /auth/step-up {method: totp}` but no way
to enroll a secret, confirm it, show the QR, disable it, or regenerate recovery
codes. As frozen, a privileged first login cannot satisfy the mandatory-2FA
requirement, and step-up-by-TOTP presumes a secret that nothing provisions.

Required change: add to core.md a 2FA group: `POST /me/2fa/enroll` (returns
provisioning secret + otpauth URI), `POST /me/2fa/confirm` (verifies a code, issues
recovery codes once), `POST /me/2fa/disable` (step-up gated), and
`POST /me/2fa/recovery-codes/regenerate` (step-up gated). Enforce that privileged
roles cannot reach privileged surfaces until enrolled.

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-02 (S2) Impersonation token can perform step-up actions and actions are not attributed to the real actor
File: `core.md` (impersonation).

`POST /hq/impersonation/start` returns a token "acting as" the target user with
their permissions. Nothing bars that session from step-up-gated destructive actions
(refunds, payout changes, role grants) if the target is privileged, and the audit
attribution for actions taken during impersonation is unspecified.

Required change: core.md must state that (a) impersonation tokens carry an
`impersonated_by` claim, (b) every action performed under impersonation writes its
audit row with `actor` = the impersonating hq_admin and a `on_behalf_of` = target,
and (c) `RequireStepUp` denies the SECURITY.md Section 3 step-up actions under any
impersonation token regardless of an armed window. Q4 asserts an impersonation
session cannot issue a refund, change a payout account, or grant a role.

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-03 (S2) No role/permission grant endpoints, though 8A.1 requires step-up on role grants
Files: `identity.md`, `core.md`.

Spatie teams roles (`estate_admin`, `estate_manager`, `accountant`, `security`,
etc.) gate everything, and 8A.1 lists "role grants" as a step-up action, but no
endpoint assigns or revokes an estate role. `estate_user` membership creation is
implied by invitations and occupancies, but elevating someone to manager or
accountant has no contracted path, so it cannot be step-up gated or audited.

Required change: add role-management endpoints (for example
`GET/POST/DELETE /estates/current/members/{user}/roles`) owned by Identity/Core,
marked step-up required and audited, with object-level checks that only an
`estate_admin` may grant within their estate and no one may self-escalate.

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-04 (S2) No payout account management endpoints, though refunds depend on them and they are a fraud target
Files: `billing.md`, `deposits.md`.

`deposits.md` refund takes `payout_account_id: 55` and `payout_accounts` is in the
schema (PLAYBOOK 5, B2), but no endpoint creates, changes, or lists a payout
account. Changing a payout destination redirects real money, so 8A.1 lists
"payout account changes" as a step-up action. Without a contracted, step-up-gated,
audited endpoint, this control cannot exist.

Required change: add payout-account endpoints to billing.md (create/list/update),
step-up required on create and change, audited, with object-level ownership (an
account belongs to a unit/estate the caller administers) and the account number
stored via encrypted cast (SECURITY.md 5).

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-06 (S2) No NDPR data-subject export or deletion/anonymization endpoints
Files: `core.md`, cross-cutting (A5 messaging, Addendum B devices).

8A.5 requires export and deletion flows for data subjects, with ledger integrity
preserved by anonymizing rather than deleting. A5 says the NDPR export includes the
user's own messages; Addendum B says device tokens are in the export and destroyed
on account deletion. No endpoint provides any of this.

Required change: add `GET /me/data-export` (self-service, step-up gated, async job
returning a signed archive spanning the user's data across modules including
messages and devices) and a data-subject deletion request that routes to a
step-up-gated admin anonymization flow (replace PII with a stable pseudonym on the
user row and message authorship; keep wallet, invoice, payment, deposit, and audit
integers and references). Document both in core.md.

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-07 (S2) No session / Sanctum token listing and revocation endpoints
File: `core.md` (`/me`).

8A.1 requires Sanctum tokens "listed per device in the user's security page, and
remotely revocable," and new-device logins to notify the account. `/me/devices`
covers FCM push devices (Addendum B), which is a different registry; there is no
way to see active login tokens/sessions or revoke a specific one (the stolen-device
control).

Required change: add `GET /me/sessions` (active tokens: device name, last used, ip,
created) and `DELETE /me/sessions/{id}` (revoke one; revoking all except current is
a convenience variant). Tie token creation at login to a `security.new_device`
notification.

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-11 (S2) Shortlet check-in composes credentials across module seams and re-exposes the gate code plaintext without a clear audit and reveal boundary
File: `shortlet.md` (`/shortlet/bookings/{booking}/check-in`, `GET /shortlet/bookings/{booking}`).

Check-in returns the gate code in plaintext (`"code": "480912"`), the STAYER badge
token, and a WiFi reveal token to the owner/manager caller, minting Access and WiFi
credentials "via internal seams." Two gaps: (1) the contract does not state that
each seam runs through the owning module Service so Access and WiFi each write their
own `audit_logs` row and the composed issuance is audited under the booking; (2)
nothing bounds re-exposure. `GET /shortlet/bookings/{booking}` (owner/manager scope)
must not re-return the active gate code plaintext on every read, or a manager can
silently read a stayer's live gate code repeatedly without a reveal audit. The
WiFi side is already correct (a `reveal_token`, not plaintext).

Required change: shortlet.md must state that check-in delegates minting to Access
and WiFi Services (each audited), records a single composed `booking.provisioned`
audit row, and that the plaintext gate code is returned only in the check-in
response and in the stayer's own `/stay/{booking}` session; the owner/manager
`GET /shortlet/bookings/{booking}` returns credential references and status, not the
plaintext code, after issuance. Treat check-in under `throttle.credential-reveal`
(already specified) and require the caller to hold manager or owning-owner scope on
the unit (object-level).

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

---

## S3

### SEC-P2-08 (S3) Consequential mutations lack idempotency or a state guard
Files: `deposits.md`, `billing.md`, `community.md`.

`POST /deposits/{deposit}/deductions` mutates the ledger (`deducted_kobo`) but is
not IDEMPOTENT: a double-submit creates two deductions and understates the refund.
`POST /dunning/{id}/send` and `POST /broadcasts/{id}/send` can double-send on retry.

Required change: mark the deduction create IDEMPOTENT (Idempotency-Key), and require
`dunning/send` and `broadcasts/send` to advance status under a row lock
(approved to sent, draft to sent) so a second call is a no-op or `409` (SECURITY.md
8).

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-09 (S3) Password breach/weakness check is not stated on password-set paths
File: `core.md` (`/auth/register-invite`, and any password change).

8A.1 mandates a server-side breach/weakness check on password set. The contract
describes register-invite with `{token, name, password}` but does not require the
check, so a builder could ship a length-only rule.

Required change: note on `register-invite` (and future password change/reset) that
the password is validated server-side against the breach/weakness check
(SECURITY.md 4.1) and rejected with `422 validation_failed`, `fields.password`.

Status: OPEN (build-phase)

### SEC-P2-10 (S3) New-device login notification is not in the contract
File: `core.md` (`/auth/login`, `/auth/otp/verify`).

8A.1 requires new-device logins to notify the account, a key stolen-credential
signal. The login responses do not mention it.

Required change: state that a login or OTP verify from an unrecognized device or IP
emits a `security.new_device` notification (in-app + email) through the standard
stack.

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-12 (S3) Cross-estate screening reads are under-throttled and their audit is unstated
File: `access.md` (`POST /screening`, `POST /gate/plate-lookup`).

`/screening` runs a person/plate against local plus global `network_flags` and can
return another estate's due-process note (PII about a flagged individual). It uses
`throttle.default` and no audit is specified, so a guard account could enumerate the
network watchlist or harvest due-process notes.

Required change: mark `/screening` (and `network_flags` reads) as audited, return
the minimal flag subset plus note, and apply a tighter throttle than `throttle.default`
(reuse `throttle.credential-reveal` or a screening-specific limit). Note that
network flags surface as advisory, never an automatic block (already stated).

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-13 (S3) The `/uploads` primitive has no dedicated abuse ceiling or scope binding on the token
File: `core.md` (`/uploads`).

`POST /uploads` is `throttle.default` and returns an `upload_token`. Nothing binds
the token to the issuing user or a max count, so it is a storage-exhaustion and
cross-scope surface (a token minted for `avatar` reused for `inspection`).

Required change: state that `upload_token` is bound to the issuing user and the
requested `scope`, single-use, 15-minute expiry, and that the consuming mutation
rejects a scope mismatch; apply a per-user upload rate ceiling (SECURITY.md 10).

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-14 (S3) AI access/booking tools need an explicit object-scope statement in the wire contract
File: `ai.md`.

`create_access_code`, `book_amenity`, and `create_ticket` are executed by the model
under the user's permissions, but ai.md states permission-checking in prose only.
Because these mint access credentials and reservations, the contract should pin that
the tool re-checks object scope server-side (mint only for the caller's occupied
unit) exactly as a controller would.

Required change: add a line to ai.md Section 4 (or the AI checklist reference) that
each mutating tool re-runs the same Policy and object-ownership check as its REST
counterpart, and the model naming another unit cannot widen scope (SECURITY.md 12.3).

Status: RESOLVED-BY-CONTRACT 2026-07-20 (pre-freeze amendment)

### SEC-P2-15 (S3) Resident-created meter readings can falsify consumption
File: `utilities.md` (`POST /meters/{id}/readings`).

`MeterReadingPolicy@create` is unqualified. If residents may post readings for their
own meter, a resident could understate consumption or manipulate a low-balance
forecast. Meter Snap already routes low-confidence to a review queue, but manual
create has no review gate.

Required change: state that resident-submitted readings (if allowed) are marked
`source: self` and flagged for staff review before they drive billing/vending, or
restrict manual create to staff/admin with residents limited to Meter Snap.

Status: OPEN (build-phase)

---

## S4 / observations

### SEC-P2-16 (S4, OBSERVATION) Sequential integer IDs across resources
Invoices, occupancies, bookings, messages, gate logs, and more expose sequential
integer ids. Object-level policies and tenancy scoping are the real defense (and are
specified), so this is acceptable defense-in-depth posture, not a leak. Tour requests
already use opaque references for the public surface. No change required; Q4's IDOR
sweep is the proof.

Status: OPEN (build-phase)

### SEC-P2-17 (S4, OBSERVATION) Paystack webhook could add an IP allowlist
`/webhooks/paystack` is correctly HMAC-verified, deduped, and re-verified
(billing.md, SECURITY.md 9). An optional Paystack source-IP allowlist would add
defense in depth. Not required; the HMAC plus transaction re-verify is sufficient.

Status: OPEN (build-phase)

### SEC-P2-18 (S4, OBSERVATION) SOS raise is not idempotent
`POST /sos` can create duplicate alerts on a double tap. This errs toward safety
(never drop an SOS) and is acceptable; de-duplication can happen at the console.
No change.

Status: OPEN (build-phase)

### SEC-P2-19 (S4, OBSERVATION) Consent records have no explicit schema representation
8A.5 and SECURITY.md 14.4 require consent timestamps and notice versions at
collection points (invitation acceptance, stayer identity, tour request, waitlist).
The contract does not surface a consent field. Low risk to capture during build;
flagged so builders add the columns. Not a contract-blocking change.

Status: OPEN (build-phase)

### SEC-P2-20 (S4, OBSERVATION) Document and wifi-card rich text depends on one sanitizer
WiFi instructions, house rules, handbook, marketplace, and broadcast bodies all
render rich text. The contract correctly routes these through `SanitizedHtml`
(SECURITY.md 7.2). B7 owns the single sanitizer; a regression there is systemic, so
Q2/Q7 must include an XSS payload test per rich-text field. No contract change.

Status: OPEN (build-phase)

---

## Cross-module seam notes (called out per brief)

- Shortlet check-in minting Access and WiFi credentials: SEC-P2-11 (S2) above.
- Shortlet OTP stayer token being booking-scoped: SEC-P2-05 (S1) above. These two
  are the load-bearing seams; both must be closed before B5 builds check-in.
- Amenity paid bookings and utility vends riding the M4 rails: correctly IDEMPOTENT
  and server-priced (amenities.md, utilities.md, billing.md). No finding.
- Occupancy close firing the Access/Badge/WiFi revocation sweep (identity.md,
  access.md, badge.md, wifi.md): the event-driven revocation is correctly
  server-side and audited. No finding; Q4 must prove a closed occupancy's codes,
  badge, and unit wifi visibility all die.

## Required-change tracking

The S1 and all S2 findings require CHANGELOG amendments before their owning modules
build: SEC-P2-01, 02, 07 (B1/Core), 03 (B1/Identity), 04 (B2/Billing), 05 and 11
(B5/Shortlet), 06 (B1/Core). The orchestrator arbitrates any conflict with the
frozen-contract discipline in DECISIONS.md.
