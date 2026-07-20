# R3: Industry UX Truths for CasaPro OS

Principal design research, wave R3. Scope: the UX jobs of the Nigerian premium estate-management industry, translated into per-surface requirements and flow decisions for CasaPro OS. Grounded in the Casa Verde and First Light system (Playbook Section 1), the glass-with-restraint direction (Section 8), and the resident-facing additions in Addendum A (community messaging, M14) and Addendum B (push).

This report is deliberately opinionated. Where a decision must be made, I name my recommended option and why. No code. No em dashes.

---

## 0. How to read this document

Nine surfaces, each with concrete UX requirements the builders can implement without re-deriving them:

1. Gate Station (security guards, cheap tablets, sunlight)
2. Resident surfaces (ages 22 to 75, mixed digital literacy)
3. Estate manager and accountant console (tables, reconciliation)
4. Diaspora owner monthly report (executive clarity, dollar revenue)
5. Shortlet stayer first five minutes (OTP, badge, WiFi, no prior app install)
6. Badge verification psychology (making a digital ID feel trustworthy at a gate)
7. Community chat M14 (Nigerian estate WhatsApp norms translated)
8. The push pre-permission moment (Addendum B)
9. B2B landing page (estate excos and property developers)

Then: anti-patterns to ban, the top 10 flow decisions with recommendations, and the shortlist of decisions the design-lead must ratify.

---

## 1. The ground truths that shape every surface

Before per-surface work, five environmental facts about this market that the whole design must absorb. These are not preferences, they are constraints.

**1.1 Connectivity is intermittent, not absent.** Nigerian PropTech contends with "poor broadband penetration" and low digital literacy as named, structural challenges (THISDAYLIVE PropTech Dec 2025; propertyaccess.ng). Gates sit in concrete guard houses and basement barriers where signal drops. The design center of gravity must be offline-tolerant: the badge, the WiFi card, and the latest access codes must render from cache with a visible freshness stamp (already mandated in Playbook 3 M3 and Section 8 Flutter parity). Treat "no network right now" as a normal state with a designed appearance, never an error screen.

**1.2 Power is intermittent.** Estates run on grid plus diesel plus inverter. Tablets at the gate are frequently on battery and frequently dimmed to save it. This compounds the sunlight problem in 1.3 and argues for a battery-light Gate Station (dark base UI, no heavy continuous animation on that surface specifically).

**1.3 The gate device is cheap and the sun is brutal.** Guards do not carry rugged 1000-nit field tablets. They carry entry-grade Android tablets (often 300 to 450 nits) mounted or handheld in direct equatorial sun. Sunlight-readable guidance calls for 800 to 1000+ nits and optical bonding to hold a contrast ratio above 10 outdoors (Waysion; valanoipc). We cannot change their hardware, so we must win the contrast war in software: maximum luminance contrast, no glass translucency on the gate surface, no thin type. This is the single most important accessibility fact in the product.

**1.4 The age band is real and wide.** Residents span 22 to 75. Age-friendly mobile research is specific: minimum body text around 20pt for senior users, font weight 700 or heavier for legibility, enlarged and well-spaced touch targets because declining motor control makes small or crowded controls error-prone, and error-tolerant flows (Springer Aging Clin Exp Res 2025, PMC12350549; arxiv 2504.12690). A 75-year-old owner and a 24-year-old tenant use the same Resident app. The floor must serve the 75-year-old; the ceiling can delight the 24-year-old.

**1.5 WhatsApp is the incumbent, not a blank slate.** Every estate already runs on WhatsApp groups with well-known social dynamics: the complainer, the self-appointed peacemaker, political and market-trading noise, and admins fighting to keep order (Zikoko "10 People in Every Nigerian Estate WhatsApp Group"; stsolutions WhatsApp etiquette; privateproperty.co.za golden rules). M14 does not introduce chat to these people. It competes with a habit. That reframes the entire M14 design brief from "add messaging" to "give them the parts of WhatsApp they rely on, minus the parts they hate."

---

## 2. Surface A: The Gate Station (security screen, cheap tablet, sunlight, non-technical guard)

The Gate Station at `/console/gate` is the harshest UX environment in the product and the one most likely to fail silently in the field. The guard is often non-technical, sometimes low-literacy, standing, one-handed, in glare, under time pressure with a car waiting.

### 2.1 Findings

- Sunlight readability is a contrast problem first and a brightness problem second. On hardware we do not control, software contrast is our only lever. High contrast lets field workers "distinguish text, icons, form fields, and warning messages quickly" (valanoipc). Anti-glare and optical bonding are hardware answers we cannot assume, so the software answer is uncompromising luminance separation.
- The glassmorphism that defines the rest of CasaPro (translucent panels over an emerald gradient) is actively harmful here. Translucency reduces text-to-background contrast, and the ambient gradient behind glass is exactly the mid-tone wash that disappears in sun. The Playbook already anticipates this with the "Gate Station usable in sunlight (high-contrast mode toggle, giant type)" line in Section 8. This report hardens that from a toggle into the default.
- Guards do a very small number of tasks over and over: verify a code, look up a plate, log a walk-in, hit panic. Playbook M2 confirms this exact set. The screen should be four big destinations, not a dashboard.

### 2.2 UX requirements (Gate Station)

- **Dedicated high-contrast theme, on by default, not opt-in.** The Gate Station does not inherit the glass theme. It uses opaque surfaces: near-black background (`--cp-abyss` solid, no gradient, no blur) with `--cp-porcelain` text, and `--cp-gold` and `--cp-jade` reserved as solid state colors (verified, pending) rather than translucent glows. Target luminance contrast well above the AA 4.5:1 floor, aim for 7:1 or higher on all primary text, because the effective contrast in sun is a fraction of the measured contrast.
- **Giant type and giant targets.** The verification code, the resident name, and the ACTIVE or DENIED verdict are the largest elements on screen (think 48 to 72px for the verdict). Primary action buttons are full-width or half-width blocks, minimum 64px tall (well above the 44px floor in Section 8), with at least 12px of dead space between them so a gloved or hurried thumb cannot mis-tap. Follow the older-adult guidance (weight 700+, generous spacing) as the baseline, not the exception.
- **Four-tile home, verb-labeled.** Home screen is four large tiles: Verify code, Check plate, Log walk-in, Panic. Each tile is a color-coded block with an icon and a one-word verb. No nested menus, no hamburger, no settings visible to the guard. Panic is visually distinct (`--cp-coral`, held-to-fire to prevent accidental triggers, per M6 SOS).
- **The verdict is a full-screen color state, not a chip.** When a code is verified, the whole result area floods to a solid jade panel with a large check, the visitor photo (if present), name, unit, and validity window. A denied or expired code floods coral. Color plus icon plus text, never color alone (a guard should be able to read the verdict by color from two steps back and confirm by text up close). This is the single clearest signal we can give a non-technical guard.
- **Offline tolerance is designed, not errored.** If the tablet drops signal mid-shift, the station keeps verifying against a cached signed set of currently-valid codes and badges, and shows a small persistent "Offline, last synced 9:12am" ribbon in amber rather than a blocking error. Any action that truly needs the server (logging a new walk-in with photo) queues and shows a "will sync" state. Never present a guard a spinner that never resolves.
- **Vision as assist, never as authority.** Plate Glance (Playbook 7A) reads a plate photo and surfaces context, but the guard confirms and the barrier never opens on vision alone. The UI must make the confirm step unmistakable and never auto-advance.
- **Minimal continuous motion on this surface.** The signature "code minting" animation belongs on the resident side. At the gate, motion costs battery and can smear in sun. Keep gate motion to instant state changes (the verdict flood) and nothing ambient.
- **Literacy hedges.** Pair every critical control with an icon and, where feasible, support the guard's confirmation with photo-first verification (show the visitor's expected photo large so the guard matches a face, not a spelling). Consider an optional audio confirmation tone for verified vs denied so a guard glancing away still gets the verdict.

Anti-pattern to ban on this surface: glass panels, gradient backgrounds, thin or light-weight type, color-only status, hamburger menus, and any flow that dead-ends offline.

---

## 3. Surface B: Resident surfaces (ages 22 to 75, mixed digital literacy)

One app, one web home, serving a 24-year-old renter, a 45-year-old owner-occupier, and a 75-year-old landlord who barely uses a smartphone. Design to the least confident user without punishing the most confident.

### 3.1 Findings

- Age-friendly research is consistent and specific: simplified navigation, enlarged text and targets, error tolerance, and adjustable text size materially raise usability and satisfaction for older users (Springer 2025; PMC10557006 systematic review). Low digital literacy and cognitive overload are the named failure modes.
- The most-used resident jobs are narrow: pay the service charge, let a visitor in, show my badge, log a complaint (ticket), get the WiFi. Everything else is secondary. A home screen that leads with these wins across the whole age band.

### 3.2 UX requirements (Resident)

- **Respect the platform text-size setting, and offer an in-app size control.** Do not hard-code a single body size. Honor OS Dynamic Type / font scale, and provide a simple A / A+ / A++ control in the resident profile. Never let type fall below roughly 16px on web body, and treat 18 to 20px as the comfortable default for primary content given the older cohort.
- **Task-first home, not feed-first.** The resident home leads with a small set of large action cards (Pay, Invite guest, My badge, Report issue, WiFi) above any announcements feed. A 75-year-old should accomplish the top job in one tap from launch.
- **One primary action per screen.** Older-adult guidance and general clarity both point the same way: each screen has one obvious next step, styled as the gold primary `CasaButton`, with secondary actions visibly demoted. Avoid two equally-weighted CTAs.
- **Error tolerance and confirmation for consequential actions.** Money movement and access granting get a plain-language confirm step and an easily reversible or clearly explained outcome. Never rely on a fast toast alone to confirm that a payment succeeded; use the `ConfettiOnce` plus a persistent receipt state (Section 8 reserves confetti for payment success, which is correct).
- **Plain, warm, sentence-case copy in the brand voice.** "Your guest code is ready" beats "Access credential provisioned." The Playbook voice (confident, warm, precise, active verbs, no em dashes) is itself an accessibility feature for the low-literacy and older users.
- **Pidgin and English parity where AI touches copy.** The AI safety block already responds in English or Nigerian Pidgin matching the user (Playbook Section 7). Human-authored resident microcopy should stay simple enough to be understood across that literacy range.
- **Glass is fine here, but keep text panels legible.** The dusk-emerald glass system can shine on the resident surfaces because these are viewed indoors on the user's own phone at their own brightness. Still honor the Section 8 rule: a darkening overlay under text-heavy glass panels to hold AA on the gradient.

Anti-pattern to ban: dense dashboards as the resident landing, gesture-only interactions with no visible affordance, tiny icon-only controls without labels, and destructive actions reachable without confirmation.

---

## 4. Surface C: Estate manager and accountant console (living in tables and reconciliations)

The estate manager and accountant are power users who live in lists: arrears, invoices, payments to reconcile, tickets, gate logs. Their job is throughput and accuracy. This is a productivity surface, and its aesthetic obligation is legibility and speed, not decoration.

### 4.1 Findings

- Reconciliation is the accountant's central pain. Modern property-management reconciliation flows auto-match roughly 70 to 90 percent of straightforward items by date, amount, and memo, then route the exceptions to a prioritized queue with attached evidence, assignees, due dates, and comment threads (rocketstatements; usedatabrain). CasaPro already has the raw material for this: Paystack webhook to match to receipt (M4 automatic reconciliation). The UX job is to make the unmatched exceptions the star of the screen.
- Bulk action is the throughput multiplier. Best practice: a persistent floating action bar that appears on multi-select, stays while scrolling, adapts to selection count, and overflows extra actions into a More menu (eleken; uxdworld; Pencil and Paper enterprise tables). Manager tasks (send reminders, generate invoices, approve, export) are inherently batch operations.
- Role-based views are foundational, not premium: the accountant, the manager, and the facility lead each need a different default lens on the same data (usedatabrain, Second Nature). CasaPro's RBAC (Playbook Section 2.7) already encodes these roles; the console layout should default each role to its own home.

### 4.2 UX requirements (Manager and Accountant console)

- **The `DataTable` primitive is the workhorse and must be first-class.** Sticky header (already in Section 8), sticky first column for identity (unit or name), skeleton rows on load, column sort, saved filters, and inline status chips. Every list is filterable and exportable (a cross-cutting Playbook rule in Section 3). Money uses the `AmountText` mono, kobo-aware primitive so columns align on the decimal and scan vertically.
- **A dedicated reconciliation workspace, exceptions-first.** Do not show the accountant a giant ledger. Show a small "Needs your attention" queue of unmatched or ambiguous payments at the top, each row carrying the candidate match, the amount, the source (transfer / DVA / card), and one-tap Match or Reject. Auto-matched items collapse into a confirmed count ("142 auto-reconciled today") that expands on demand. This mirrors the 70 to 90 percent auto / exception-queue pattern and respects the accountant's scarce attention.
- **Persistent bulk-action bar on every list.** Multi-select checkboxes, a floating bar that reports the selection count and offers the relevant batch verbs (Remind, Invoice, Approve, Export, Assign), overflow into More. The bar stays docked while the table scrolls. This is the difference between an estate manager clearing 300 arrears in one pass versus 300 passes.
- **Approvals inbox with one-tap approve / deny and step-up where money or access is involved.** The Automation Core already defines an Approvals inbox (Section 7A). Surface it as a badge-counted destination in the console shell; each pending item shows the payload snapshot, the requested action, and approve / deny, with step-up auth on refunds, payouts, and role grants (Section 8A). Approval SLAs nudge automatically.
- **Density toggle.** Power users want comfortable-vs-compact row density. Offer it. Default to comfortable (older managers exist too), let the daily accountant switch to compact.
- **Role-default landing.** On login, the accountant lands on Money (arrears, reconciliation), the facility lead on Operations (tickets, assets due), the manager on the estate overview. Do not make every role start on the same generic dashboard.
- **Manager Copilot renders tables and charts from tool JSON, not walls of prose** (Playbook Section 7, feature 8). When a manager asks "who is in arrears over 90 days," the answer is a sortable, exportable table, not a paragraph. Keep the copilot answer visually consistent with the native `DataTable` so it feels like the same product.

Anti-pattern to ban: heavy glass and blur on dense financial tables (it kills row scanning), decorative charts with no decision attached, forcing single-record editing where a batch action is the real job, and burying reconciliation exceptions inside a full ledger.

---

## 5. Surface D: Diaspora owner monthly report (executive clarity, dollar revenue)

This is the dollar-revenue surface (Playbook M12) and it must feel executive-grade. The reader is a busy owner abroad who wants to know, in one glance, that their asset is fine, their money is accounted for, and nothing needs them. The monthly AI-written Owner Report is the product's most important recurring artifact of trust.

### 5.1 Findings

- Executives do not read comprehensive packs. They scan for the few things they care about, find them or do not, and form a view. Information overload leads to disengagement, not better decisions (Fathom "Design Reports Executives Actually Use"; Okun data storytelling). The winning structure is layered by time budget: five-minute answer up top (executive summary), thirty-minute detail below (statements and KPIs), one-hour depth in supporting sections (variance and commentary).
- Data storytelling beats data dumping: select and order data to tell a coherent story with context, finding, and a concrete recommendation, rather than presenting everything (Okun; Visme monthly management report guide). This is exactly what a deep-model AI writer should produce.
- Lean KPI selection matters: remove metrics nobody acts on; keep only decision-driving numbers (simplekpi; domo). For an owner that is: is my unit occupied and by whom, is the service charge current, is rent recorded, are there open issues, and what did the estate do this month.

### 5.2 UX requirements (Owner Report and Diaspora suite)

- **Invert the pyramid: verdict first.** Open with a one-line status the owner can absorb in seconds: for example "All clear this month. Unit occupied, service charge current, no open issues." Then a compact KPI strip (occupancy status, service charge state, rent recorded, open tickets, inspection status). Then the narrative and detail below for those who want it. This is the five-minute / thirty-minute / one-hour ladder made concrete.
- **Executive visual restraint.** This surface leans into the luxury glass and Fraunces display type more than any other, because the owner is not a power user grinding tables, they are a discerning reader forming an impression of competence. Big numbers in the display serif, generous whitespace, one hero figure per section. Restraint signals control, which is the whole brand promise ("your estate, expertly run").
- **NGN with a USD toggle, rate stamped.** Show naira by default with a clear USD toggle; store and display the exchange rate used per report (Playbook M12 mandates rate stored per report). Never show a bare converted figure without the rate and date, or you undermine trust with a number the owner cannot reconcile.
- **Evidence one tap away, not front-loaded.** Inspection photos, ticket photos, and receipts live behind clear links in each section, not dumped into the summary. The summary asserts, the detail proves.
- **Consistent monthly rhythm and format.** The report should look the same every month so the owner learns where to look. Consistency is itself an executive-reporting best practice (they scan for the things they care about in the same place). Same section order, same KPI strip, same "what needs you" callout (usually empty, which is the point).
- **A single explicit "needs your attention" block.** If nothing needs the owner, say so proudly. If something does (a large levy pledge, a deposit dispute), it is the one thing surfaced above the fold with a clear action. Executives want to know the exceptions, not re-read the routine.
- **Deliverable in email and in-app, identical.** Playbook M12 delivers the report both ways. The email version must survive email clients (the diaspora owner may read on a phone in another timezone), so the in-app glass richness degrades gracefully to a clean, high-contrast email layout that keeps the verdict-first structure.

Anti-pattern to ban: a forty-line data dump, charts without a stated takeaway, USD figures with no rate context, burying the one thing that needs the owner beneath routine metrics, and a report whose layout changes month to month.

---

## 6. Surface E: The shortlet stayer, first five minutes (OTP, badge, WiFi, never installed the app)

The shortlet stayer arrives at the gate having never installed CasaPro. They booked through an owner or a manager. Within five minutes they need to get past the gate, prove who they are, and get online. This is a hospitality moment, and hospitality has already solved it: the winning pattern is app-free, browser-first, and sub-two-minutes (hotelsmarters 2026 guide; Canary mobile check-in; TipRanks app-free check-in).

### 6.1 Findings

- Contactless, app-free check-in is now baseline expectation, especially for under-40 leisure and business travelers (hotelsmarters). Browser-based flows deliver keys and WiFi within minutes with no download.
- The first three minutes in the room reinforce everything the arrival promised: the personalized welcome, the WiFi already paired, one-tap access to what they need (hotelsmarters; SiteMinder). CasaPro's equivalent: gate code, STAYER badge, WiFi card, house rules, all provisioned automatically on check-in (Playbook M10 auto-provisioning and Automation Core booking.confirmed stock automation).
- OTP is the right first-auth for a stayer with no account. Best practice: email OTP (Playbook already uses email OTP for stayers, Section 6 and 8A), single input field for easy paste and autofill, `autocomplete="one-time-code"`, `inputmode="numeric"` not `type=number`, auto-submit on the last digit, and show how many digits to expect (Twilio iOS OTP; NN/g passwordless; designary auto-validate). Ten-minute expiry, aggressive throttles (Section 8A).

### 6.2 UX requirements (Stayer)

- **App-free by default, PWA/web-first.** The stayer's entire first session runs in the mobile browser via a link (SMS or email or a QR at the gate). No forced download. The Flutter app is an optional upgrade, never a gate. This aligns with M4 auth (`POST /auth/otp/request` + `/verify`) and the reality that nobody downloads an estate app for a two-night stay.
- **One link to a single check-in screen.** The stayer taps a booking link and lands on a branded check-in page: "Welcome to [Estate], [Name]." One field: email (or the OTP if the link is already identity-bound). Minimal friction, one primary action.
- **OTP done right.** Single input, numeric inputmode, `one-time-code` autofill, auto-submit on completion, digit-count shown, a visible resend timer, and a clear fallback ("Didn't get it? Resend" and "Use a different email"). Uniform-time responses and throttles per Section 8A, but invisible to the honest guest.
- **The first-five-minutes payload, in order.** Immediately after verify, present a single stacked "Welcome pack" screen: (1) the STAYER badge (photo/name/unit/validity window, gold seal), (2) the gate access code as a big number plus QR, (3) the WiFi card with reveal-on-hold password and the native WIFI QR that iOS/Android join in one tap (Playbook M9), (4) house rules acknowledgment. This is CasaPro's "personalized welcome screen with the WiFi already paired" moment (hotelsmarters).
- **Everything is time-boxed and visibly expiring.** The badge, code, and WiFi card carry the booking window and visually expire at checkout (Playbook M9 stayer credentials, M10 auto-revocation). Show the checkout date on the card so the stayer never wonders when access ends.
- **House rules as a light, one-tap acknowledgment, not a wall of legalese.** Digital house rules acknowledgment (M10) should be skimmable, brand-voiced, and confirmable in one tap, gating nothing critical but recorded for the deposit and dispute trail.
- **Graceful for the low-tech stayer.** Big type, big buttons, and a "call the estate" contact visible if anything fails, because a stayer stuck at the gate at night with a dead code is the worst failure in the product.

Anti-pattern to ban: forcing an app install before check-in, multi-field OTP boxes that fight autofill and paste, `type=number` OTP inputs, a check-in flow longer than a couple of screens, and any credential that does not show its own expiry.

---

## 7. Surface F: Badge verification psychology (what makes a digital ID feel trustworthy to a guard at a gate)

The resident badge (Playbook M3) and the public verification page `GET /v/{token}` have one job that is entirely psychological: make a guard, in seconds, believe this phone is showing a real, current, valid identity, not a screenshot. This is the same problem transit staff, event bouncers, and airline gate agents solved, and their solutions are well documented.

### 7.1 Findings (the trust mechanics)

- **Motion defeats the screenshot, and everyone knows it.** Wallet "barcode security animation" is a shimmering, moving outline that only animates when the device is in motion or continuously loops, and its explicit purpose is to confirm "the pass is actively displayed on a phone and not a static image," making it "hard to accurately replicate with a screenshot" (PassKit). Staff are trained to tilt the phone and watch the shimmer. Motion is the single most persuasive freshness signal for a human verifier.
- **Freshness signals beat static seals.** Boarding passes now update live so staff "can trust the information is current and accurate, not a stale screenshot" (Navan; EZQR 2026). A visible live element (a ticking timestamp, a rotating token, a "verified 3 seconds ago") tells the guard the credential is alive.
- **Overt optical features signal authenticity at a glance.** Physical ID security relies on overt optically-variable devices (holograms that shift color and image with viewing angle) precisely because they give "immediate verification of authenticity to the naked eye" (Scribos; Kinegram). The digital analog is a seal that visibly reacts to light or motion, not a flat printed-looking logo.
- **Consistency and sharpness read as legitimate.** Mobile passes are trusted partly because "screen brightness is consistent and the barcode is sharp," where printed passes crinkle and degrade (EZQR). A badge that auto-boosts brightness and renders crisp seals looks more official than a dim, low-res one.
- The server side is already strong: HMAC-signed tokens rotating every 24h, dying instantly on occupancy close, rate-limited public verification returning only the public subset (Playbook M3, Section 8A). The design job is to make that invisible security legible to a human at the gate.

### 7.2 UX requirements (Badge and verification page)

- **A signature verification motion, the product's one gate-side flourish.** When the verification page loads (or when the guard opens the badge), the gold seal performs a deliberate "minting" or shimmer sweep, and the ACTIVE state animates in rather than appearing statically (Section 8 already specifies the gate-code mint moment and the badge "animated verification shimmer" primitive). This is the tilt-the-phone trust cue, adapted. It must be motion the guard can trigger or re-trigger by refreshing, so a screenshot visibly fails to reproduce it.
- **A live freshness signal on the badge.** Show a small rotating or ticking element tied to the 24h token rotation: for example a live "Verified [time]" that visibly updates, or a subtle animated ring around the QR that only moves on a live render. Pair it with the QR that itself rotates. A screenshot freezes both; a live badge does not.
- **Brightness boost on open** (already in Section 8 Flutter parity and M3). Crisp, high-contrast seal and photo. A sharp badge reads as authentic; a dim one invites suspicion.
- **Photo-forward layout.** The resident's photo is large and primary, because the guard's real verification is face-to-badge, then badge-to-status. Name, unit, role, estate seal, and the big ACTIVE / EXPIRED verdict in color surround the photo.
- **The verdict is unambiguous and color-flooded**, same principle as the Gate Station: ACTIVE in jade with a check, any other state in coral or amber, never color alone.
- **The public verification page is deliberately minimal and official.** `GET /v/{token}` shows photo, name, estate, status, gold seal animation, and nothing else (M3). Its restraint is the trust signal: it looks like a system endpoint, not a marketing page. Include the estate branding/seal so it feels endorsed by the estate the guard works for.
- **Offline badge is clearly stamped "last valid as of."** The cached offline badge (M3, Section 8) must show its freshness honestly. A guard trusts "valid as of 8:04am today" far more than an undated card, and honesty here protects the product's credibility when it matters.

Anti-pattern to ban: a purely static badge (indistinguishable from a screenshot), color-only status, an undated offline badge, exposing any private data on the public page, and a seal that looks like a flat logo rather than a reactive, minted mark.

---

## 8. Surface G: Community chat M14 (translating Nigerian estate WhatsApp norms)

M14 is expected to become the highest daily-engagement surface (Addendum A). But it enters a market where estate WhatsApp groups are entrenched and their pathologies are famous. The design brief is not "build chat," it is "keep what residents rely on, fix what they hate, and give admins the control WhatsApp never did."

### 8.1 Findings (the WhatsApp reality this must beat)

- Nigerian estate WhatsApp groups have recognizable failure modes: the chronic complainer, the self-appointed peacemaker whose diplomacy fails, political arguments, and unsolicited buying and selling, all of which admins struggle to police (Zikoko; stsolutions; privateproperty.co.za). These are the reasons some estates have already migrated to dedicated software (nairaland; the search results explicitly note WhatsApp arguments driving estates toward property-management platforms).
- The proven governance answer is channel separation: security in one place, official notices in another, and a general chit-chat group for the noise (privateproperty.co.za golden rules; stsolutions). WhatsApp Communities' own guidance is about enforcing rules and empowering admins (whatsapp.com/communities). Addendum A already encodes exactly this with estate / building / group channel types, channel admins, pin, slow mode, and @everyone gating.
- Digest fatigue is the number one reason estate group members mute or leave: constant pings for messages they do not care about. Addendum A's notification matrix is explicitly engineered "so email stays welcome, not spam," with coalesced reactions and hourly digests for channel chatter versus immediate for mentions and replies. This is the single most important thing M14 gets right that WhatsApp gets wrong.

### 8.2 UX requirements (M14 community)

- **Channel separation is the anti-chaos feature, make it obvious.** Lead the channel list with the estate's General, the resident's building channel, and any interest groups, visually grouped. Official / management channels carry a distinct treatment (a subtle gold marker) so a management notice never gets lost in banter. This directly implements the "separate security / notices / chit-chat" norm that estates already know works.
- **Mention etiquette designed in, not left to culture.** `@everyone` is restricted to channel admins by default (Addendum A), and the composer should make that restriction visible: a resident typing `@` sees co-members (autocomplete scoped to channel co-members only, never the estate directory, per A2/A5), and `@everyone` is simply not offered to non-admins. This prevents the WhatsApp "everyone gets tagged for nothing" fatigue at the interaction level, not just the notification level.
- **Digest fatigue controls surfaced at the moment of pain.** When a channel is noisy, the resident should be one tap from muting it (8h / 1 week / forever, per Addendum A) directly from the channel header and from the notification itself. Mute must silence everything except manager @everyone where the estate allows. Default new-message email to the hourly digest, not per-message, so the product is quiet by default and residents opt into more, never dig out of spam.
- **Moderation tools that match resident expectations.** Estate admins expect to pin the important message, delete the offensive one, slow the flood, and remove the abuser (Addendum A channel-admin powers). Surface these as calm, one-tap admin affordances on each message (pin, delete-with-reason, report triage) and on the channel (slow mode toggle). The report-message flow feeds the AI triage queue (fast-tier classification, human-decided). Hard deletes are audited with reason. Managers police less when the tools are good.
- **"Catch me up" fights the backlog dread.** The AI catch-up summary of unread messages (Addendum A) is the antidote to returning to 200 unread messages. Surface it prominently at the top of any channel with a large unread count. This is a genuine improvement over WhatsApp and worth featuring.
- **Reactions absorb low-value noise.** The fixed reaction set (thumbs up, heart, clap, laugh, sad, fire) lets residents acknowledge without adding a "noted, thanks" message that pings everyone. This directly reduces the message volume that drives digest fatigue. Reaction notifications are coalesced by design (A notification matrix). Make reacting fast and obvious (long-press or hover ReactionBar per the D-Lead micro-order).
- **Departure is clean and history survives.** When an occupancy closes, the member loses all channel access instantly while history is retained per the estate retention setting (Addendum A automation on OccupancyClosing). No ghost members, no ex-resident lurking, which is a real WhatsApp trust problem estates complain about.
- **Design consistency with the rest of CasaPro.** The chat uses the glass MessageBubble primitives (sent/received/system variants) and the brand voice for all system messages, so M14 feels like part of an operating system, not a bolted-on clone. System messages (X joined, message pinned) are visually quiet.

Anti-pattern to ban: per-message email by default (instant digest fatigue), unrestricted @everyone, mention autocomplete that exposes the full estate directory (enumeration and privacy risk, banned in A5), one giant channel for everything, and moderation buried in menus.

---

## 9. Surface H: The push pre-permission moment (maximizing opt-in)

Addendum B is explicit: never ask at first launch. A designed pre-permission moment appears after the first meaningful event. The research strongly validates this and lets us specify exactly how to maximize the yes.

### 9.1 Findings

- Pre-permission priming lifts opt-in substantially. A cold, unprepared native ask lands around 35 to 45 percent; a priming strategy can reach 60 to 75 percent, roughly a 2 to 3x improvement, and pre-prompts can add up to 30 percent (Plotline; PushEngage iOS priming). Batch's own guidance: show a pre-permission screen after a meaningful action, explain the value, show good examples, state frequency, and always include a "later" button.
- Timing beats copy: trigger the ask after a value moment (a completed action, a first success), not during onboarding (SEM Nexus; Plotline; Batch). Addendum B nails the trigger choice already: after first successful login into an estate, or after the first visitor code is minted.
- The hard cost of a cold ask: on iOS, once a user denies the native prompt, you cannot trigger it again in-app. Users who feel pressured opt out permanently; users offered "later" often opt in on the next trigger (mobiloud; Batch). So the pre-permission screen exists precisely to make sure the one native prompt is only fired at a warm, willing user.

### 9.2 UX requirements (pre-permission moment)

- **Fire it at the value moment, exactly as Addendum B specifies.** The best trigger is the first minted visitor code: the resident has just experienced the product doing real work, and push (guest arrived at the gate) is the natural continuation. First successful login is the fallback trigger. Never at cold launch.
- **One glass card, four content beats.** Following Batch's editorial principles: (1) value ("Know the moment your guest arrives at the gate"), (2) a concrete example (a mock "Chidinma has arrived at the gate" preview, which also matches Addendum B's redaction-safe template), (3) frequency honesty ("Only for things that matter: gate arrivals, receipts, and mentions"), (4) two buttons: a gold primary "Turn on alerts" and a quiet "Maybe later." The "later" button is non-negotiable, it protects the one native prompt.
- **Only the primary button triggers the OS prompt.** The native permission dialog fires solely when the user taps "Turn on alerts," so the native yes-rate is high because only willing users reach it. "Maybe later" dismisses and re-arms the soft-ask for a future value moment (respecting that iOS gives one shot).
- **Category framing raises quality opt-in.** Thematic / category opt-in outperforms an app-wide all-or-nothing ask (Batch preference centers). Frame push around the categories residents actually want (Access, Money, Community mentions) rather than "notifications" generically, and let them refine per-category later in preferences (Addendum B per-category toggles).
- **Respect the decline permanently and provide a later pathway.** A decline is honored; the app stays fully functional on polling and the in-app center (Addendum B). A settings pathway lets a user turn push on later without nagging. Never re-prompt aggressively.
- **The pre-permission card lives in the brand glass system** and uses the redaction-safe example copy from Addendum B B3, so what the card promises is exactly what the lock screen will show. Promising detail the redaction rule will strip would break trust on the very first notification.

Anti-pattern to ban: asking at first launch, a native prompt with no priming, an all-or-nothing "allow notifications" framing, a pre-permission card without a "later" option, and example copy that shows content the redaction rule forbids on a lock screen.

---

## 10. Surface I: The B2B landing page (converting estate excos and property developers)

The public marketing site (Playbook route `/`, D-Lead owned, brief in Section 8) sells to two B2B buyers: estate executive committees (residents' association excos, often volunteers) and property developers building luxury towers. These are considered, multi-stakeholder purchases, not impulse signups. The waitlist CTA posts to a `leads` table.

### 10.1 Findings

- B2B buyers need proof before they give contact details. The highest-leverage elements: named client logos (name them, "including X, Y, Z," rather than generic counts), specific testimonials with metrics, quantified outcomes, and security/compliance statements placed near the CTA, not buried in the footer (grafit; caffeinemarketing; instapage). Multi-format social proof, especially video and reviews, can lift B2B SaaS conversion dramatically.
- Hero should be problem-first: headline names the pain, subhead presents the solution, one prominent CTA, with proof layered in above the fold; short headlines (under ~44 chars) and one CTA outperform crowded heroes (grafit; genesysgrowth).
- Short forms convert: five or fewer fields convert markedly better than long forms (unbounce/instapage). For a waitlist, ask for almost nothing.
- Different buyers need different trust signals and CTA language: enterprise (developers) versus SMB self-serve (a small estate exco) want different framing (directive; firstpagesage). CasaPro spans both, so the page needs segment-aware sections.

### 10.2 UX requirements (landing page)

- **Lead with the estate's real pain in the exco's own words.** The Playbook already prescribes a problem-first hero ("the problem, 60% default stat") and a living product hero (an animated Estate Console fragment: a payment reconciling, a gate code minting, a badge verifying) over the dusk-emerald field with a Fraunces headline. Keep the headline short and pain-named ("Run the estate like a pro," or a pain-first variant), one gold CTA, product-as-imagery (no stock photos, per Section 8).
- **The product is the proof.** Because the hero animates the real console doing real work (reconcile, mint, verify), it doubles as the demo. This is stronger than a screenshot for a skeptical exco who has been burned by vaporware. Lean into it.
- **Segment the page for the two buyers.** One track for estate excos (service charge collection, gate security, community, arrears down, transparency), one for developers and luxury towers (white-label / branding override per M0, diaspora suite as a sales asset, the executive owner report). The Playbook already lists "white-label for towers" and "the diaspora suite" as sections. Make each buyer see themselves quickly.
- **Trust signals near the CTA, not the footer.** Security and NDPR posture (Playbook Section 8 already lists a "security/NDPR posture" section, and Section 8A is a genuine competitive asset) should sit adjacent to the waitlist CTA, because for an exco handling residents' money and PII, "is my data and my residents' money safe" is the deciding objection. Name the concrete controls (audit trail, step-up on money, tenant isolation) in buyer language.
- **Named social proof as it becomes available.** At launch there may be few logos; use founding-estate names and specific outcomes as soon as real ("Collections up from X to Y at [Estate]") rather than generic "trusted by many." Reserve space in the design for this from day one.
- **A near-frictionless waitlist.** The CTA posts to `leads` (Section 8). Ask for the minimum: name, estate/company, email, role (exco vs developer), and optionally unit count so sales can prioritize. Five fields or fewer. Consider partial capture. Do not gate the pitch behind a long form.
- **CasaPro Intelligence as the differentiator section.** The AI story (collections agent, owner reports, copilot, anomaly sentinel) is the wedge against incumbents like OurProperty NG, Gate Africa, and Luchismart, who compete on features but not on an AI-operated model (Playbook positioning: "automation-first, AI-operated"). Give it a dedicated, restrained section that shows, not tells.
- **Mobile-first and fast.** Excos and developers will open the link on a phone from a WhatsApp forward. The page must load fast on Nigerian mobile networks and read perfectly on a small screen. Do not let the glass composition tank performance on mid-range Android (this ties to R1's glass-performance work).

Anti-pattern to ban: stock photography, a feature-list hero with no pain named, multiple competing CTAs, security posture buried in the footer, a long lead form, generic "trusted by leading estates" with no names, and a hero animation heavy enough to jank on a mid-range phone.

---

## 11. Anti-patterns to ban across the product (consolidated)

1. Glass, blur, gradients, or thin type on the Gate Station or any sunlight surface. Opaque, maximum-contrast, giant type only.
2. Color-only status anywhere a verdict matters (gate, badge, arrears). Always color plus icon plus text.
3. Any flow that dead-ends on lost connectivity. Offline is a designed state with a freshness stamp, never an error.
4. A static badge indistinguishable from a screenshot. Motion and a live freshness signal are mandatory trust cues.
5. Feed-first or dashboard-first resident home. Task-first, one primary action per screen, respect OS text scaling.
6. Heavy glass on dense financial tables. Legibility and vertical money-column scanning win over decoration on the console.
7. Reconciliation presented as a full ledger. Exceptions-first queue with auto-matched items collapsed.
8. Per-message community email by default. Quiet by default: digests and coalescing, immediate only for mentions and replies.
9. Unrestricted @everyone and directory-wide mention autocomplete. Admin-gated broadcast, co-member-scoped autocomplete.
10. Push asked at cold launch or as an all-or-nothing native prompt with no priming and no "later."
11. Forcing a shortlet stayer to install an app before check-in. App-free, browser-first, OTP done right.
12. Owner reports as forty-line data dumps. Verdict-first, one hero number per section, evidence one tap away.
13. Em dashes anywhere. Commas, colons, parentheses (Playbook Section 1 voice rule).

---

## 12. Top 10 flow decisions, with my recommendation

Each is a real fork the builders will hit. My recommended option and rationale.

**Decision 1: Gate Station theme, glass or opaque high-contrast.**
Recommend: a dedicated opaque high-contrast theme, on by default, no glass, no gradient. Rationale: on cheap sub-500-nit tablets in equatorial sun, translucency destroys the only lever we control (software contrast). The Playbook already sanctions a high-contrast gate mode; this promotes it from toggle to default. The rest of the product keeps its glass identity; the gate is the deliberate exception.

**Decision 2: Gate verdict presentation.**
Recommend: full-area color flood (jade ACTIVE / coral DENIED) with a large icon, giant name, and photo, readable from two steps back. Rationale: a non-technical guard under time pressure needs a verdict he cannot misread, by color at distance and by text up close. A small chip fails in glare.

**Decision 3: Badge anti-screenshot mechanism.**
Recommend: adopt the wallet-pass playbook, a motion-based verification shimmer on the gold seal plus a live "verified [time]" freshness element plus the rotating QR, with brightness boost on open. Rationale: motion is the proven human trust cue that a screenshot cannot fake (PassKit, EZQR). Our server security (HMAC, 24h rotation) is already strong; this makes it legible to a human at the gate, which is the actual job.

**Decision 4: Shortlet stayer, app-first or web-first.**
Recommend: web-first, app-free by default; app is an optional upgrade. Rationale: hotel research is unanimous that app-free browser check-in is now baseline, and nobody installs an estate app for a two-night stay. Email OTP plus a single check-in page delivers badge, code, and WiFi in the first five minutes. This also matches the existing OTP auth endpoints.

**Decision 5: Community email notification default.**
Recommend: quiet by default, hourly digest for channel chatter, immediate only for mentions, replies, and manager @everyone, reactions coalesced. Rationale: digest fatigue is the number one reason residents mute or leave estate groups. Addendum A already engineers this; the decision is to hold the line on "quiet by default" rather than mirroring WhatsApp's ping-everything behavior. This is our biggest advantage over the incumbent.

**Decision 6: @everyone and mention scope.**
Recommend: @everyone admin-only by default (estate setting can widen); mention autocomplete scoped strictly to channel co-members. Rationale: prevents both the fatigue pathology (everyone tagged for nothing) and the privacy/enumeration risk (directory harvesting), the latter banned in Addendum A5. Interaction-level prevention beats notification-level cleanup.

**Decision 7: Push pre-permission trigger.**
Recommend: fire the pre-permission card at the first minted visitor code (fallback: first successful login), one glass card with value, example, frequency, and a mandatory "later," native prompt only on the primary tap. Rationale: priming at a value moment lifts opt-in from ~40 percent to 60 to 75 percent, and the first code is the moment push (gate arrival) becomes obviously useful. iOS gives one native shot, so we spend it only on warm users.

**Decision 8: Console reconciliation layout.**
Recommend: an exceptions-first reconciliation workspace, auto-matched items collapsed into a confirmed count, unmatched routed to a prioritized queue with one-tap Match/Reject and attached evidence. Rationale: this mirrors the proven 70 to 90 percent auto-match / exception-queue pattern and respects the accountant's scarce attention. A raw ledger buries the 10 to 30 percent that actually needs a human.

**Decision 9: Owner report structure.**
Recommend: verdict-first inverted pyramid (one-line status, KPI strip, then narrative, then evidence on tap), consistent monthly format, NGN default with rate-stamped USD toggle, one explicit "needs your attention" block. Rationale: executives scan for the few things they care about and disengage from data dumps. Consistency and a clear exceptions callout are what make the diaspora owner trust the estate month after month, which protects the dollar-revenue surface.

**Decision 10: Landing page structure for two buyers.**
Recommend: problem-first animated product hero, two segmented tracks (estate exco vs developer/tower), security and NDPR posture placed adjacent to the CTA, a five-field-or-fewer waitlist, CasaPro Intelligence as the differentiator section. Rationale: B2B buyers need proof before contact and different signals per segment; the living product hero doubles as demo and proof, and security-near-CTA answers the exco's deciding objection (residents' money and PII).

---

## 13. Decisions the design-lead must ratify

Short list, each with my recommended call. These need a human sign-off because they set cross-cutting policy.

1. **Ratify the Gate Station as a formal theme exception to the glass system** (opaque high-contrast, default on). Recommended: yes. Without this the flagship gate flow fails in the field, and field failure at the gate is reputationally fatal.

2. **Set the product's minimum resident body type and adopt OS text-scaling respect plus an in-app A/A+/A++ control.** Recommended: 18px comfortable default on resident surfaces, honor Dynamic Type / font scale, never below 16px. The 22-to-75 age band makes this a correctness issue, not a preference.

3. **Approve motion as a load-bearing trust mechanism on the badge, and budget the engineering for a live (not static) verification render.** Recommended: yes, this is the difference between a trusted credential and a screenshot. Define the one signature verification motion here and reuse the gate-code mint language.

4. **Commit to app-free, web-first shortlet check-in as the canonical stayer path.** Recommended: yes. If the org instead wants app-first, that is a strategic reversal worth an explicit DECISIONS.md entry, because it contradicts hospitality baseline and the OTP-for-stayers architecture.

5. **Lock "quiet by default" as the notification philosophy across M14 and push** (digests and coalescing over instant pings; category-framed opt-in). Recommended: yes. This is CasaPro's defensible advantage over WhatsApp and over feature-parity incumbents, and it must be a policy, not a per-feature afterthought.

6. **Decide how aggressively the console leans into glass on data-dense surfaces.** Recommended: a "console density" variant of the design system that dials translucency and blur down on tables and reconciliation while keeping the brand identity, so power users get legibility and residents/owners get the luxury glass. Coordinate with R1 (glass done right) and R2 (motion) so the three research streams converge on one coherent system rather than three.

---

## 14. Source list

- Waysion, sunlight-readable tablet guide. https://www.waysion.com/blog/sunlight-readable-tablet-guide/
- Valano IPC, choosing an outdoor sunlight-readable tablet. https://www.valanoipc.com/how-to-choose-the-best-sunlight-readable-tablet-outdoor-use/
- Springer, Aging Clinical and Experimental Research 2025, age-friendly mobile design systematic review. https://link.springer.com/article/10.1007/s40520-025-03157-7
- NCBI PMC12350549, optimizing mobile app design for older adults. https://www.ncbi.nlm.nih.gov/pmc/articles/PMC12350549/
- arXiv 2504.12690, accessibility recommendations for senior mobile UIs. https://arxiv.org/html/2504.12690v1
- PMC10557006, design guidelines of mobile apps for older adults. https://pmc.ncbi.nlm.nih.gov/articles/PMC10557006/
- Plotline, how to improve push notification opt-in rates. https://www.plotline.so/blog/how-to-improve-push-notification-opt-in-rates
- Batch, how to improve the push opt-in rate. https://doc.batch.com/guides-and-best-practices/orchestration/how-to-improve-the-push-opt-in-rate
- PushEngage, iOS push permission priming patterns. https://www.pushengage.com/ios-push-notification-permission/
- SEM Nexus, push notification timing and opt-in data. https://semnexus.com/push-notification-timing-data-opt-in-rates
- MobiLoud, average push opt-in rate. https://www.mobiloud.com/blog/push-notification-opt-in-rate
- PassKit, what is barcode security animation. https://help.passkit.com/en/articles/8855957-what-is-barcode-security-animation
- EZQR, boarding pass QR codes 2026 guide. https://ez-qr.com/blog/qr-codes-for-boarding-passes-complete-2026-guide
- Navan, what is a mobile boarding pass. https://navan.com/resources/glossary/what-is-mobile-boarding-pass
- Scribos (KURZ), what are security holograms. https://www.scribos.com/blog/what-are-security-holograms
- Kinegram, secure hologram technology strengths and limits. https://www.kinegram.com/events-insights/details/what-is-secure-hologram-technology
- Twilio, best practices for OTP input forms on iOS. https://www.twilio.com/en-us/blog/developers/best-practices/best-practices-for-otp-input-forms-in-ios
- Nielsen Norman Group, passwordless accounts, OTPs and passkeys. https://www.nngroup.com/articles/passwordless-accounts/
- Designary, automatically validate one-time passcodes. https://blog.designary.com/p/automatically-validate-one-time-passcodes
- Hotel Smarters, contactless check-in 2026 solution guide. https://hotelsmarters.com/blog/contactless-check-in
- Canary Technologies, hotel mobile check-in guide. https://www.canarytechnologies.com/post/hotel-mobile-check-in
- SiteMinder, hotel mobile check-in complete guide. https://www.siteminder.com/r/hotel-mobile-check-in/
- Eleken, bulk action UX guidelines. https://www.eleken.co/blog-posts/bulk-actions-ux
- Pencil and Paper, enterprise data table UX patterns. https://www.pencilandpaper.io/articles/ux-pattern-analysis-enterprise-data-tables
- Databrain, property management dashboards KPIs and best practices. https://www.usedatabrain.com/blog/property-management-dashboards
- Rocket Statements, automating property reconciliation. https://www.rocketstatements.com/blog/how-property-management-companies-can-automate-bank-statement-reconciliation-in-2026
- Fathom, design reports executives actually use. https://www.fathomhq.com/blog/design-reports-executives-actually-use
- Okun Data, data storytelling for executives. https://okundata.com/blog/data-storytelling
- Visme, monthly management report guide. https://visme.co/blog/monthly-management-report/
- SimpleKPI, KPI reports explained. https://www.simplekpi.com/Blog/kpi-reports-explained-a-complete-guide
- Grafit Agency, SaaS landing page best practices. https://www.grafit.agency/blog/saas-landing-page-best-practices
- Genesys Growth, designing B2B SaaS landing pages 2026. https://genesysgrowth.com/blog/designing-b2b-saas-landing-pages
- Instapage, B2B landing page lessons. https://instapage.com/blog/b2b-landing-page-best-practices
- Caffeine Marketing, best B2B SaaS landing page examples 2025. https://www.caffeinemarketing.com/blog/20-best-b2b-saas-landing-page-examples
- Unbounce, state of SaaS landing pages. https://unbounce.com/conversion-rate-optimization/the-state-of-saas-landing-pages/
- Zikoko, 10 people in every Nigerian estate WhatsApp group. https://www.zikoko.com/life/people-nigerian-estate-whatsapp-group/
- Sectional Title Solutions, WhatsApp etiquette in community scheme groups. https://www.stsolutions.co.za/navigating-whatsapp-etiquette-in-community-scheme-groups/
- Private Property, golden rules for WhatsApp communities. https://www.privateproperty.co.za/advice/lifestyle/articles/golden-rules-for-whatsapp-communities/7199
- WhatsApp, enforcing community rules and managing members. https://www.whatsapp.com/communities/learning/enforcingrules
- THISDAYLIVE, PropTech transforming real estate operations Dec 2025. https://www.thisdaylive.com/2025/12/15/proptech-how-technology-is-transforming-real-estate-operations/
- Property Access NG, Nigeria PropTech startups digitizing housing. https://propertyaccess.ng/proptech-startups-digitizing-housing/
- OurProperty NG, visitor management software. https://ourproperty.ng/our-solutions/visitor
- Gate Africa, estate management system Nigeria. https://gate.africa/
