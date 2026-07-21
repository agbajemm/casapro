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
