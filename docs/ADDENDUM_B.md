# CasaPro OS, Addendum B: Push Notifications (real delivery, FCM)

Save as `docs/ADDENDUM_B.md`, then paste the Injection Prompt (B7) into the running Fable orchestrator session. This addendum upgrades the playbook's stubbed `PushDriver` into a production push rail for the Flutter app (residents and stayers). Staff and admins have no mobile app, so push targets occupant roles only; staff-side urgency (SOS, gate alerts) continues to live on the realtime console per the playbook.

---

## B1. Human prerequisites (you do these once; the build stays green without them)

1. Create a Firebase project (suggested id: `casapro-os`). Add an Android app with package `com.casaproos`; download `google-services.json` into `mobile/android/app/`. Add an iOS app with the same bundle id; download `GoogleService-Info.plist` into `mobile/ios/Runner/`.
2. In Firebase project settings, generate a service-account JSON. Place it at `storage/app/firebase/service-account.json` (gitignored) and set `FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json` in `.env`.
3. iOS delivery additionally requires an Apple Developer account: create an APNs auth key and upload it to Firebase Cloud Messaging settings, and enable the Push Notifications capability in Xcode (macOS or Codemagic, per the playbook's iOS note). Android works fully on your local machine.
Until these exist, `PUSH_DRIVER=fake` keeps every test and feature green; switching `PUSH_DRIVER=fcm` lights up real delivery with zero code changes, the same pattern as the AI key.

## B2. Backend: the push rail

- **Driver:** `FcmPushDriver` implements the existing `PushDriver` interface using the FCM HTTP v1 API (via the maintained Firebase PHP SDK, added through docs/DEPS.md). `FakePushDriver` remains the default and records sends for assertions.
- **Channel:** a `push` notification channel plugs into the existing Laravel notification stack, so every notification class in the system gains a `toPush()` representation next to its database and mail representations. One stack, three rails; no parallel system.
- **Device registry:** the contract's `POST /me/devices` becomes fully alive: register on login and on FCM token rotation, store platform, model, app version, and last_seen; multiple devices per user; `DELETE /me/devices/{id}` on logout; automatic pruning when FCM reports a token unregistered or invalid. Device tokens are access-controlled, included in NDPR export, and destroyed on account deletion.
- **Delivery semantics:** every push carries a data payload with a `route` deep link (identical to the email deep links) plus `estate_id` context for multi-estate users; collapse keys group bursts (one visible notification per chat channel, per invoice, per ticket); Android notification channels and iOS thread ids map to the category set in B4; TTLs set per category (a visitor-arrival push expires in 30 minutes, a receipt does not need to).
- **Quiet hours:** default 22:00 to 07:00 Africa/Lagos per user (editable in notification preferences): non-urgent categories are held and delivered as a morning summary push; the urgent set (visitor at gate, SOS acknowledgment, security notices from management, @everyone from managers where the estate setting says so) bypasses quiet hours.
- **Observability:** `push_deliveries` log (notification, device, status, provider error) with a small HQ deliverability panel (sent, delivered-ish, pruned tokens) alongside the existing metering.

## B3. Privacy rule for push content (security-architect ratifies into SECURITY.md)

Lock screens are public. Push titles and bodies never contain: balances or amounts owed, gate or access codes, WiFi passwords, OTPs, or message bodies from private-ish contexts beyond a short preview. Category templates enforce this centrally (for example: "Your guest Chidinma has arrived at the gate", "New payment receipt is ready", "3 new messages in General", "You were mentioned by Ada"). The full detail always lives one tap away behind the deep link and the app's auth. Message-preview length is a user preference (full preview, sender only, generic), defaulting to sender only.

## B4. Category map (merges with Addendum A's matrix; push column now active)

| Category | Examples | Default push behavior |
|---|---|---|
| Access | Guest arrived at gate, code used, stayer check-in ready | Immediate, urgent set |
| Money | Receipt, invoice issued, invoice due reminder, refund status | Immediate, quiet-hours held |
| Community | Mention, reply, @everyone, reaction (coalesced), channel messages | Mention/reply/@everyone immediate; reactions coalesced; channel messages collapse to one per channel; digests never push |
| Operations | Ticket status changes, amenity booking starts soon, WiFi rotation applied | Immediate, quiet-hours held |
| Stay | Booking confirmed, welcome pack, checkout reminder, deposit outcome | Immediate, quiet-hours held |
| Announcements | Estate broadcasts | Immediate; management can flag urgent to bypass quiet hours |

Per-user, per-category toggles extend the existing notification preferences; per-channel community settings from Addendum A apply on top. In-app and email behavior from the playbook and Addendum A are unchanged; push is additive.

## B5. Flutter integration

- `firebase_messaging` for delivery plus `flutter_local_notifications` for foreground display; Android channels created at first run matching B4 with correct importance levels; iOS badge counts wired to the unread rollup.
- **Permission UX:** never ask at first launch. A designed pre-permission moment appears after the first meaningful event (first successful login into an estate, or first visitor code minted): one glass card explaining what push is for, then the OS prompt. Declines are respected with a settings pathway later; the app remains fully functional without push (polling and in-app center already exist).
- Token lifecycle wired to `POST /me/devices` (on login, on `onTokenRefresh`, delete on logout); background and terminated-state taps resolve through one `PushRouter` that maps `route` payloads onto go_router destinations (same table as email deep links); foreground messages render as local notifications unless the user is already on the exact screen (a chat push for the channel you are reading becomes a silent list update).
- Offline and multi-estate: payload `estate_id` switches context on tap if needed, honoring membership checks.

## B6. Ownership, tests, QA

- **B9 (new module-builder run):** backend rail: driver, channel, device lifecycle, templates and category map, quiet-hours engine, coalescing, `push_deliveries` + HQ panel, preference extensions, Pest coverage using the fake driver (assert payload shapes, redaction rule, quiet-hours holds, collapse keys, token pruning). Paths: `app/Modules/Push/**` plus its preference screens under `resources/js/Pages/Push/**`.
- **F5 (new flutter-builder run):** everything in B5, owning `mobile/lib/core/push/**`; widget tests for the permission moment; integration tests for token registration, tap-through deep links (mocked messages), and the foreground suppression rule.
- **QA:** golden journey 16: guard logs the seeded visitor at the Gate Station and the resident device receives the arrival push (fake-driver assertion in CI; one manual FCM smoke checklist in docs/RUNBOOK.md for when real creds land); Q4 adds the push abuse pass: redaction rule holds across every template, no endpoint lets a user trigger arbitrary push to others, device registry enforces ownership, pruning works on provider-invalid responses.

## B7. Injection Prompt (for the running orchestrator session)

```
Scope addition, Addendum B: read docs/ADDENDUM_B.md fully. It upgrades the stubbed PushDriver into a real FCM push rail for residents and stayers. Integrate phase-aware, the same pattern as Addendum A:
1. Log the scope change in docs/DECISIONS.md. Amend the contract: docs/api/push.md (device lifecycle, preference extensions, payload and deep-link schema) and a docs/api/CHANGELOG.md entry.
2. Run the security-architect (foreground) scoped to B3 and the device-token lifecycle; it appends to docs/SECURITY.md and writes docs/qa/checklists/push.md. Resolve S1/S2 findings before building.
3. Add the Firebase PHP SDK need to docs/DEPS.md and install it yourself. Write docs/BUILD_ORDERS/B9.md and docs/BUILD_ORDERS/F5.md from B2 to B6 with the security checklist embedded.
4. Sequence: B9 first (background); when its endpoints and fake-driver tests are green against seeds, run F5. If Addendum A's B8/F4 are still in flight, B9 may run in parallel with B8 (disjoint paths), but F5 starts only after F4's foundation touchpoints are merged to avoid mobile routing conflicts.
5. Extend Section 12 with golden journey 16 and the Q4 push abuse pass; run the relevant Q agents over the new surface and fix-loop to the standing release bar. PUSH_DRIVER stays fake in CI; add the manual FCM smoke checklist to docs/RUNBOOK.md and the B1 human-prerequisite steps to README.md.
6. Additive migrations only; full suite green; STATE.md appended; commit "addendum-b: push notifications" at each gate. Constraints unchanged: tenancy law, ownership matrix (B9 and F5 paths exclusive as defined), notification-stack reuse, redaction rule, no em dashes anywhere.
```
