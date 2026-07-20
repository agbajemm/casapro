# Research Synthesis and Design Brief

Orchestrator synthesis of R1_LUXURY_GLASS.md, R2_MOTION.md, and R3_INDUSTRY_UX.md.
This document resolves the three reports into single decisions and is the binding
Design Brief for the design-lead (B7) and a reference for every builder. Contested
calls are logged in docs/DECISIONS.md. Where this document is silent, the
underlying report governs; where reports disagree, this document governs.

---

## 1. Resolved conflicts and ratified calls

The three reports converged far more than they collided. Five calls needed
arbitration:

**1.1 Gate Station theme: opaque, and DEFAULT, not a toggle.** R1 (sunlight
research), R2 (minimal gate motion), and R3 (cheap sub-500-nit tablets) all
land in the same place. RATIFIED: the Gate Station uses a dedicated opaque
`gate` theme with zero glass, zero gradient, zero ambient motion, on by
default. This promotes the PLAYBOOK Section 8 "high-contrast mode toggle" to
the default state; the toggle now exists only to switch back to standard
theme indoors. Logged as a playbook deviation in DECISIONS.md.

**1.2 Badge liveness motion vs the one-signature-moment law.** R1 restricted
specular sweeps to one-shot (badge open, code mint). R2 and R3 want a slow
liveness shimmer loop (every 6 to 8s) as the anti-screenshot trust signal.
RESOLVED: both. The badge gets a one-shot gold sweep on open (its signature)
AND the slow low-amplitude liveness loop while displayed, because R3 shows
motion is the load-bearing trust mechanic a screenshot cannot fake, and R1
itself concedes the badge is the one place a live specular is worth the cost.
Scope is strict: badge card and public verify page only, suppressed under
reduced motion, and never shown on a stale offline-cached badge (liveness must
never imply freshness it cannot guarantee).

**1.3 Accent text policy.** R1's measured contrast is not a taste question:
gold and jade fail body AA over the bright gradient zone (3.4 to 3.5:1).
RATIFIED and enforced in tokens: porcelain is primary text, gold-soft is
secondary text; gold/jade/amber appear as text only at 20px+ bold or over the
25 percent scrim; coral is never text on glass (icon, border, or solid chip
only). The design system must make misuse impossible, not discouraged.

**1.4 Blur ceiling and console density.** RATIFIED: 24px is the absolute blur
ceiling (R1 Decision 2). R3's Decision 6 (console density variant) is accepted
and merged with R1's no-blur-on-lists law: the design system ships a
`console-density` surface variant for data-dense screens (tables,
reconciliation, gate logs) that drops blur entirely and reduces translucency,
keeping brand identity through the ambient field, hairlines, and type.

**1.5 Motion defaults.** RATIFIED per R2: tween is the house default with the
four no-overshoot easing tokens; critically-damped bounce-zero springs only on
gesture-following surfaces (sheets, swipe-to-reply); confetti restricted to
payment success only; reaction bloom is glow-based, never overshoot; a user
"Reduce motion" setting ships on web and Flutter, defaulting to the OS
preference.

---

## 2. The Design Brief (binding for B7)

### 2.1 Type pairing (ratified)

- Display: Fraunces (variable), used with restraint: money totals, headlines,
  badge names, verdicts.
- Body/UI: Switzer (Fontshare), self-hosted.
- Data/mono: Spline Sans Mono for codes, amounts, meter readings; kobo-aware
  AmountText renders in mono so money columns scan vertically.
- Resident surfaces: 18px comfortable body default, never below 16px, honor OS
  text scaling, in-app A / A+ / A++ control in the resident profile.
- Gate Station: 20px minimum body, 32px+ codes and names, 48 to 72px verdicts,
  weight 700+.

### 2.2 Glass spec (from R1, ratified)

Three tiers, blur capped at 24px, elevation bought with fill/border/shadow:

| Tier | Use | Fill (dark) | Blur | Radius | Shadow |
|---|---|---|---|---|---|
| 1 Inline | cards, tiles, rows, bubbles | white 8% | 12px | 16px | 0 2px 12px rgba(0,0,0,0.25) |
| 2 Floating | nav, toolbars, Composer, popovers | white 10% | 20px | 20px | 0 8px 32px rgba(0,0,0,0.35) |
| 3 Modal | GlassModal, Sheet, badge card | white 14% | 24px | 24px | 0 16px 48px rgba(0,0,0,0.45) |

Universal rules: 1px hairline border (white 15%) with inset top specular rim
on tiers 2 and 3; never nest glass in glass (inner surfaces drop blur, become
white 6% flat fills); no blur on list items ever; text-heavy tier 2/3 panels
carry an automatic black 0 to 22% gradient scrim under text; budget of one
tier-3 plus at most three tier-2 blurs on screen; `prefers-reduced-transparency`
swaps glass for near-opaque solids inside the primitive. Ambient field: abyss
to canopy-2 gradient with canopy midpoint, exactly two drifting radial glows
(jade 10 to 14% upper-left, gold 8 to 10% lower-right, 60 to 90s cycles),
optional 2 to 3% grain, painted once on its own layer. Light mode fills:
55/60/72% white over porcelain.

Flutter parity: pre-blurred painted ambient scaffold; ImageFiltered over
BackdropFilter wherever content is owned; shared BackdropKey for unavoidable
live blurs; RepaintBoundary around blurred chrome; sigma = CSS px / 2 pinned
in tokens (6/10/12).

### 2.3 Motion spec (from R2, ratified)

Duration tokens: instant 80 / fast 120 / base 180 / moderate 240 / slow 320 /
signature 480 to 720 / ambient 8000 to 16000 (ms). Easing tokens (no bounce
curves exist in the set): ease-enter (0.05, 0.7, 0.1, 1.0), ease-exit (0.3, 0,
0.8, 0.15), ease-standard (0.2, 0, 0, 1.0), ease-glow (0.4, 0, 0.2, 1.0).
The full element-by-element table in R2 Section 9 is the implementation
contract for web and Flutter alike; reduced motion collapses everything to
opacity fades and suppresses all loops, confetti, tickers, and shimmer.

Signature moments (one per flow): payment ConfettiOnce (only confetti in the
product), gate-code mint (six digits, 90ms stagger, jade glow, ~700ms, full
code appears at once under reduced motion), badge gold sweep plus liveness
loop (per 1.2 above). Money screens elsewhere are calm: tickers and fades.

### 2.4 Per-surface requirements (from R3, ratified)

- Gate Station: opaque theme default (1.1), four verb-labeled tiles (Verify
  code, Check plate, Log walk-in, Panic held-to-fire), full-area jade/coral
  verdict floods with icon plus text plus photo, 64px targets, offline as a
  designed state with amber "last synced" ribbon, vision assists never
  auto-advance, optional audio verdict tone.
- Resident: task-first home (Pay, Invite guest, My badge, Report issue, WiFi),
  one primary action per screen, plain warm sentence-case copy, confirmation
  on money and access actions, glass welcome but scrims on text panels.
- Console: DataTable is first-class (sticky header and first column, saved
  filters, density toggle defaulting comfortable); reconciliation is
  exceptions-first (auto-matched collapse to a count, unmatched queue with
  one-tap Match/Reject); persistent bulk-action bar on every list; Approvals
  inbox badge-counted in the shell with step-up on money/access; role-default
  landings (accountant to Money, facility to Operations, manager to overview);
  Manager Copilot answers render as native DataTables, not prose;
  console-density variant per 1.4.
- Diaspora owner report: verdict-first inverted pyramid (one-line status, KPI
  strip, narrative, evidence one tap away), identical structure every month,
  NGN default with rate-stamped USD toggle, one explicit "needs your
  attention" block, executive restraint (Fraunces numbers, whitespace, one
  hero figure per section), email version degrades gracefully.
- Stayer first five minutes: app-free web-first via link or QR; OTP done right
  (single field, numeric inputmode, one-time-code autofill, auto-submit,
  visible resend timer); then one stacked Welcome pack screen: STAYER badge,
  gate code big plus QR, WiFi card with reveal-on-hold and native WIFI QR,
  one-tap house rules. Every credential shows its expiry.
- Badge: photo-forward, color-flooded verdicts, live freshness element tied to
  token rotation, brightness boost, offline badge honestly stamped "last valid
  as of". Public verify page minimal and official.
- M14 chat: channel separation with gold marker on official channels;
  @everyone admin-gated and invisible to non-admins in the composer; mention
  autocomplete co-members only; one-tap mute from header and notification;
  quiet-by-default emails (hourly digest for chatter, immediate for mentions
  and replies, coalesced reactions); Catch me up surfaced on big unread
  counts; reactions absorb acknowledgment noise; bubbles are non-blurred
  (only channel header and Composer blur, per R1 Section 8).
- Push pre-permission: one glass card at the first minted visitor code
  (fallback first login), four beats (value, redaction-safe example, frequency
  honesty, gold "Turn on alerts" plus quiet "Maybe later"), native prompt only
  from the primary tap, category-framed.
- Landing: problem-first Fraunces headline over the ambient field with a
  living Estate Console fragment (payment reconciling, code minting, badge
  verifying) as the hero and the proof; two buyer tracks (estate exco,
  developer/tower); security and NDPR posture adjacent to the CTA; waitlist of
  five fields or fewer; CasaPro Intelligence as the differentiator section; no
  stock photos; fast on mid-range Android.

### 2.5 Cross-cutting policies (ratified)

- Quiet by default is the notification philosophy across M7, M14, and push:
  digests and coalescing over pings, immediate reserved for personal events
  (mention, reply, money, access). This is a product policy, not a per-feature
  choice.
- Offline is a designed state everywhere (freshness stamps, queued actions),
  never an error dead-end.
- Verdicts are never color alone: color plus icon plus word, at gate, badge,
  and arrears.
- App-free web-first is the canonical stayer path; the Flutter app is an
  optional upgrade.

### 2.6 Banned anti-patterns (consolidated, QA-enforceable)

R1's five glass bans, R2's fourteen motion bans, and R3's thirteen product
bans are all adopted. Highest-severity summary: no glass/gradients/thin type
on the gate; no blur on list items or above 24px; no nested glass; no coral
text on glass; no bounce anywhere; no confetti outside payment success; no
full-page spinners; no per-message community email default; no directory-wide
mention autocomplete; no app-gate on stayer check-in; no color-only verdicts;
no em dashes.

---

## 3. Direct instructions to B7 (build order inputs)

1. Encode the accent-text policy and the glass tiers in tokens and primitives
   so misuse is impossible (scrim auto-applies, coral text on glass is not
   expressible, blur values are fixed enum, no raw durations or curves).
2. Ship the `gate` theme and `console-density` variant as named themes in the
   token system, not per-component overrides.
3. GlassPanel implements: tier system, reduce-transparency solid swap, text
   scrim auto-enable, and the on-screen blur budget degradation (cards drop to
   flat fills beyond 6 visible).
4. Motion presets implement the R2 token table verbatim; MotionConfig
   reducedMotion user on web, disableAnimations plus in-app toggle on Flutter.
5. The styleguide page must render: all three glass tiers over the brightest
   gradient zone (the worst case), the gate theme, the console-density
   variant, every motion preset with a reduced-motion toggle, and the badge
   with its liveness loop.
6. Landing hero is the living console fragment; budget it to stay smooth on
   mid-range Android (transform/opacity only, one tier-2 blur max in the hero).
