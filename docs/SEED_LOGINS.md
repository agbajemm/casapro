# Seeded Logins

Local-dev only. Written by database/seeders/DatabaseSeeder.php (Phase 0 boot dataset).
Password for every account: `CasaPro!2026`

Estate: **Harbor Point Residences** (slug `harbor-point`, type high_rise, plan Foundation)

| Role | Name | Email | Notes |
|---|---|---|---|
| hq_admin (platform) | HQ Admin | hq@casaproos.test | Global role, outside team scope |
| estate_admin | Adaeze Okafor | admin@harborpoint.test | |
| estate_manager | Tunde Bakare | manager@harborpoint.test | |
| security | Ibrahim Musa | security@harborpoint.test | Gate Station user |
| resident | Chidinma Eze | resident1@harborpoint.test | Owner of Tower A 12A |
| resident | Femi Adeyemi | resident2@harborpoint.test | Household member, Tower A 12A |
| resident | Ngozi Obi | resident3@harborpoint.test | Tenant, Tower A 7B (annual rent reminder seeded) |
| stayer | Lola Shittu | stayer@harborpoint.test | Shortlet booking shell on 7B (checks in tomorrow 14:00) |

## B1 additions (Phase 3)

Module seeders (CoreSeeder, AutomationSeeder, IdentitySeeder) are additive and idempotent; the orchestrator wires them into DatabaseSeeder (see docs/qa/REQUESTS.md). They add, on the harbor-point estate:

- TOTP enrolled (mandatory) for the privileged actors: `hq@casaproos.test`, `admin@harborpoint.test`, `manager@harborpoint.test`. The TOTP secret is not exposed; in dev, step-up can be completed with the account password (`POST /auth/step-up {method: password}`). Password login is unaffected.
- Base notification preferences seeded for those actors.
- A valid `audit_logs` hash chain (verify with `php artisan audit:verify` once the command is wired).
- Stock `automation_rules` toggled ON: booking.confirmed provisioning, occupancy.closing clearance, occupancy.closed revocation sweep, invoice.overdue dunning.
- Identity history data: a closed occupancy on Tower A 12A (`prior-tenant@harborpoint.test`, non-login), invitations in mixed states (`pending-invite@harborpoint.test` pending, `revoked-invite@harborpoint.test` revoked; no accounts), and one open move-in flow on 7B.

## B5 additions (Phase 3)

Module seeders (ShortletSeeder, DepositsSeeder, DiasporaSeeder, ToursSeeder) are additive and idempotent; the orchestrator wires them into DatabaseSeeder (see docs/qa/REQUESTS.md). On the harbor-point estate they add:

- Shortlet: an approved listing on Tower A 7B with a 14-night rate calendar. The seeded Lola Shittu booking (`stayer@harborpoint.test`) is upgraded to a real booking over the Phase 0 `shortlet_guest` occupancy shell and checked in (provisioned gate code, STAYER badge, WiFi card via the B3 fakes). A second stayer (`prior-stayer@harborpoint.test`, non-login) is checked in then checked out to demo the revocation sweep + turnover ticket. A host-unit shortlet levy is recorded per booking.
- Deposits: a held deposit (NGN 150,000) on Lola's booking with one itemized deduction (NGN 45,000, two evidence photos), a paired completed move-in/move-out inspection set with room photos, and a positive refundable balance awaiting a step-up-gated refund.
- Diaspora: a monthly Owner Report for resident1's unit (Tower A 12A, `resident1@harborpoint.test` as the owner) with the FX rate stamped (NGN/USD 1620.50) and a lobby snapshot slot.
- Tours: a published public tour page (gallery, amenities, matterport embed, concierge enabled), three bookable slots, 12A marked available, and one scheduled request (`tunde@example.com`, ref TR-####) with a minted gate pre-clearance code.

Stayer web sessions authenticate through the OTP flow (`POST /auth/otp/request` + `/verify`) against the booking's stayer email; the returned token is scoped `stay:{occupancy_id}`, `me:badge`, `me:wifi` and dies at checkout.
