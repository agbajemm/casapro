# CasaPro OS, Addendum C: Deliveries and Parcel Management (M15)

Save as `docs/ADDENDUM_C.md`, then paste the Injection Prompt (C7) into the running Fable orchestrator session. Same discipline as Addenda A and B: contract amends through `docs/api/CHANGELOG.md`, the security-architect reviews before build, ownership stays inside new exclusive paths, and everything degrades gracefully without external keys.

Positioning: deliveries are the highest-frequency gate event in a Nigerian estate (dispatch riders, Chowdeck, Jumia, GIG, errands) and today they run on phone calls, guesswork, and a paper book at the gate. M15 turns that chaos into the daily-open surface of the resident app and the calmest screen at the Gate Station, while closing the security hole where "I get delivery" is a magic password past security.

---

## C1. What M15 is

A first-class delivery lifecycle that a courier, a guard, and a resident share in real time: expected deliveries pre-cleared by residents, walk-up deliveries logged in seconds by the guard, front-desk or guard custody with proof of handover, and "your package is at the gate" notifications on every rail (in-app, push, email). It reuses the access-code engine (M2), the notification stack (playbook 2.11 + Addenda A/B), the automation core (7A), and vision (7A) rather than inventing parallel machinery.

Scope for this program: full build for the courier-at-gate lifecycle and custody. Smart-locker hardware integration is interface-stubbed (a `LockerDriver`) and scaffolded in the UI, so an estate that installs lockers later plugs in without a rebuild.

## C2. The three actors and their flows

**Resident (app + web).**
- **Expect a delivery:** create an expected delivery (vendor name or free text, item description optional, expected window, courier phone optional, "leave at gate / call me / hand to my staff [named household member]"). This mints a short-lived delivery code (reuses M2 access-code engine, `purpose: delivery`) the resident can forward to the courier by WhatsApp/SMS. Recurring vendors (the dispatch rider who comes daily) can be saved.
- **Live status:** expected -> arrived at gate -> in custody -> out for handover / delivered -> collected, with timestamps and the guard who handled it. Resident gets notified at arrival and can tap "let them up", "hold at gate for me", or "release to my household/domestic staff [named]".
- **Proof:** on collection, the app shows who received it and an optional photo of the parcel; disputes ("I never got it") are answerable from the custody trail.

**Guard (Gate Station, sunlight-first, minimal taps).**
- **Match a code:** courier presents the resident's delivery code; guard scans/enters it, sees the resident and drop preference, logs arrival in one tap.
- **Walk-up (no code):** the common case. Guard taps "New delivery", picks the unit (fast search), snaps the parcel/waybill (Vision: Parcel Snap extracts vendor and tracking number where legible to prefill), and the resident is pinged instantly to approve entry or request hold. Perishables/food flagged so they are prioritized, never left to spoil.
- **Custody:** if held, guard records custody (shelf/pigeonhole label), and on pickup captures handover (to resident or authorized household/staff, with the badge check from M3). Everything is logged to gate_logs and the delivery record.

**Manager (console).**
- Delivery board (live and historical), custody aging (what has been sitting unclaimed and for how long), courier watchlist ties into M2 (a rider who caused trouble is flagged), volume analytics (peak hours, per-vendor mix) that feed staffing decisions, and a settings surface (custody enabled?, food priority window, auto-release-to-staff policy, locker mode when hardware exists).

## C3. Security specifics (security-architect ratifies into SECURITY.md)

Deliveries are a classic social-engineering vector, so the controls are explicit: delivery codes are single-or-limited-use and short-window like all M2 codes; **entry on a delivery is never automatic**, it always resolves to a resident approval or a standing per-resident policy the resident set themselves (never a guard default); custody handover to anyone other than the resident requires the authorized household/staff member to be a registered occupant (M1) verified by badge (M3), and that release is audited; courier phone numbers and waybill data are PII under the retention rules and purged on schedule; the walk-up flow cannot enumerate residents (unit search returns unit labels to the guard role only, never resident personal data on screen); Parcel Snap images pass the ImagePipeline and the SECURITY.md upload rules, and vision extraction is assistive only (never auto-approves entry). Q4 adds a delivery abuse pass: code replay, fake-courier entry without approval, custody misrelease, and resident-enumeration attempts must all fail and log.

## C4. Automation and AI hooks (7A/7B compliant, degrade without a key)

- **Stock automations (on by default):** delivery.arrived -> resident notified on all opted rails; delivery.in_custody -> resident reminded, then re-reminded on a schedule until collected; custody.aging past threshold -> manager + resident nudge; delivery.collected -> close + proof recorded; food/perishable arrived -> priority flag + immediate push regardless of quiet hours (Addendum B urgent set).
- **Parcel Snap (vision, fast tier, batched where possible):** extract vendor and tracking number from a waybill photo to prefill the walk-up log; low confidence routes to manual entry, never blocks the guard.
- **Concierge tie-in (M14/AI):** "Any deliveries for me?" and "hold my next delivery at the gate" work through the existing concierge tools, tenant- and user-scoped.
- All AI/vision paths show the designed disabled state without `ANTHROPIC_API_KEY`; the manual flows carry full function regardless.

## C5. Data model (all `[T]` tenant-scoped, playbook Section 4 law)

`deliveries` (unit_id, expected_by_user_id, courier_name, courier_phone, vendor, description, kind: expected|walkup, status, drop_preference, access_code_id nullable, arrived_at, custody_location, collected_at, received_by_user_id, proof_photo_path), `delivery_events` (delivery_id, type, actor_user_id, meta json) for the immutable status trail, `saved_vendors` (user_id, label, default_preference) for recurring couriers, `courier_flags` (links to M2 watchlist/network_flags). Reuses `access_codes` (purpose delivery) and `gate_logs`. Indexes: `(estate_id, status)`, `(unit_id, status)`, custody-aging query support.

## C6. API surface (amend contract, new file docs/api/deliveries.md)

`GET /deliveries` (mine, filterable by status), `POST /deliveries` (resident expects one; returns delivery code), `POST /deliveries/{id}/hold` | `/release` (resident actions incl. release-to-named-occupant), `GET /gate/deliveries` (guard board), `POST /gate/deliveries` (walk-up log, optional Parcel Snap upload token), `POST /gate/deliveries/{id}/arrive|custody|handover` (guard state transitions, handover carries the receiving occupant + badge check), `GET /console/deliveries` (manager board + analytics), `GET/PUT` delivery settings, `POST /me/saved-vendors` CRUD. LockerDriver endpoints scaffolded and marked SCAFFOLD. Envelope, idempotency on state transitions, and SSE/websocket delivery events per the platform conventions.

## C7. Ownership, design, mobile, QA

- **B10 (new module-builder run):** owns `app/Modules/Deliveries/**`, `resources/js/Pages/Deliveries/**`, and the Gate Station delivery panel under the Gate area (coordinate the shared Gate shell with B3 via a docs/qa/REQUESTS.md note; B10 adds only its panel components, B3 owns the shell). Ships schema, services reusing the M2 code engine, policies, API, resident + guard + manager UI, the stock automations, Parcel Snap wiring, seeds (a few expected and walk-up deliveries in mixed states), and Pest coverage including the C3 abuse cases. Consumes B7 primitives; no ad-hoc UI.
- **D-Lead micro-order:** two primitives: `DeliveryStatusTracker` (the arrived -> custody -> collected timeline, glass, animated step advance) and `GateDeliveryCard` (big-tap guard card, food/priority accent, one-tap actions); reduced-motion collapses the step animation to a fade.
- **F6 (new flutter-builder run):** resident delivery screens (expect a delivery + share code, live status, hold/release, saved vendors, collection proof) owning `mobile/lib/features/resident/deliveries/**`; push tie-in via Addendum B categories (Access/urgent for food); offline shows last known delivery states, clearly timestamped. Integration tests: expect-code-share, arrival-notify-approve, and release-to-staff denial when the receiver is not a registered occupant.
- **QA:** golden journey 17: resident expects a delivery and forwards the code; guard matches it, logs arrival; resident is notified and approves; parcel goes to custody; resident collects with badge check and proof photo; the full delivery_events trail is intact; a walk-up with no code pings the right unit without exposing resident PII; a food delivery bypasses quiet hours; a non-occupant cannot receive a held parcel. Q4 runs the delivery abuse pass from C3.

## C8. Injection Prompt (for the running orchestrator session)

```
Scope addition, Addendum C: read docs/ADDENDUM_C.md fully. It defines module M15 (Deliveries and Parcel Management). Integrate phase-aware, same pattern as Addenda A and B:
1. Log the scope change in docs/DECISIONS.md (including the smart-locker deferral to a stubbed LockerDriver). Amend the contract: write docs/api/deliveries.md per C6 and a docs/api/CHANGELOG.md entry.
2. Run the security-architect (foreground) scoped to C3 (delivery codes, entry-approval invariant, custody handover to badge-verified occupants only, PII retention, guard-side non-enumeration, Parcel Snap as assistive-only). It appends to docs/SECURITY.md and writes docs/qa/checklists/deliveries.md. Resolve S1/S2 before build.
3. Write docs/BUILD_ORDERS/B10.md (C2, C4, C5, C6 + security checklist, and the Gate-shell coordination note with B3) and docs/BUILD_ORDERS/F6.md (C7 mobile scope + contract), plus the D-Lead micro-order for the two primitives.
4. Sequence: B10 reuses M2's access-code engine and M3 badge checks, so it runs after those are live; dispatch the D-Lead micro-order first, then B10 (background). F6 starts after B10 endpoints are green against seeds and after Addendum B's push foundation (F5) is merged so delivery push categories resolve. If we are past Phase 5, run B10 then F6 then a targeted QA pass.
5. Extend Section 12 with golden journey 17 and the Q4 delivery abuse pass. Have Q1 cover isolation/policies on the new endpoints to 100%, Q2 the web journey, Q3 the mobile journey, Q4 the abuse pass; fix-loop to the standing release bar.
6. Additive migrations only; full suite green; update docs/SEED_LOGINS.md if seeds add actors; append STATE.md; commit "addendum-c: deliveries" at each gate. Constraints unchanged: tenancy law, ownership matrix (B10 and F6 paths exclusive; Gate shell stays B3-owned), notification-stack and access-code reuse, token economy for vision, no em dashes anywhere.
```
