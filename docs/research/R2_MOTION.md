# R2: A Motion Language for CasaPro OS

Research lead: R2 (motion systems, micro-interactions, premium fintech-grade transitions, web and Flutter parity).
Scope: page transitions, modal and popup choreography, list entrances, success moments (payment, gate-code minting, badge verification), skeletons versus spinners, spring versus tween with exact durations and easings, Framer Motion and flutter_animate implementation notes for pixel parity, and a reduced-motion strategy where every motion collapses to an opacity fade.

This report is grounded in the CasaPro brand locked in PLAYBOOK Section 1 (Casa Verde and First Light palette, Canopy greens, First Light gold, New Leaf jade), the design system in Section 8 (glassmorphism with restraint, GlassModal at 240ms, 200ms fade plus 12px rise page transitions, 30ms staggered lists, gate-code minting, badge shimmer, ConfettiOnce for payment only, nothing bounces), and the M14 messaging micro-animations in Addendum A (new-message slide-in at 180ms, reaction bloom, both collapsing under reduced motion).

The governing sentence for everything below is the brand law: luxury equals restraint plus one signature moment per flow, and nothing bounces.

---

## 1. Motion thesis for a premium estate OS

CasaPro moves money, mints access credentials, and verifies identity for a luxury and diaspora audience aged roughly 22 to 75, plus security guards reading tablets in Lagos sunlight. That combination sets the motion brief harder than a typical consumer app. The product must feel expensive and alive without ever feeling busy, and it must feel trustworthy in exactly the moments where a bank would: payment confirmation, code generation, badge verification.

Three findings anchor the whole system.

First, premium restraint is a fintech trust signal, not just an aesthetic. Stripe's payment experience is widely studied as the gold standard precisely because its delight comes from the accumulation of many small, quiet, purposeful micro-interactions rather than from any single flashy effect, with a brief spinner resolving into a clear success state and a checkmark that makes completion feel effortless (Medium, "Improve the payment experience with animations"; illustration.app, "Stripe's Payment UX"). CasaPro should copy the philosophy, not the checkmark: calm everywhere, one earned celebration per flow.

Second, motion has a physiological cost that is amplified by glass. The reduced-motion accessibility setting exists because scaling, panning, and large object movement are vestibular triggers that cause real dizziness and nausea (MDN, prefers-reduced-motion). Layering heavy motion on top of blurred glass surfaces multiplies both the perceptual load and the rendering cost. Restraint is therefore an accessibility and performance decision, not only a taste one.

Third, perceived speed is designable. Users judge interfaces that show structured progress (skeletons) as roughly 30 percent faster than identical interfaces that show an indeterminate spinner, and skeletons measurably reduce abandonment (Onething Design; UI Deploy; LogRocket). CasaPro's loading language is therefore part of the motion system, not an afterthought.

The house style that follows from this: short, decelerating, opacity-and-transform-only motion for the everyday; one deliberate, longer, jade-or-gold signature moment per flow; and a hard rule that nothing overshoots.

---

## 2. The CasaPro motion token system

All motion in web and Flutter reads from one shared token set. No feature ever writes a raw duration or a raw easing curve, exactly as PLAYBOOK Section 8 forbids raw hex. The tokens live beside the color tokens in `resources/js/design` and are mirrored in `mobile/lib/design`.

### 2.1 Duration tokens

Grounded in Material Design 3 duration guidance (m3.material.io motion tokens: short 50 to 100ms, medium 250 to 300ms, long 450 to 500ms) and tightened toward the interface-animation consensus that routine UI transitions should sit under 300ms, with 180ms feeling more responsive than 400ms (Emil Kowalski, "7 practical animation tips"; Parachute Design, optimal UI animation 200 to 500ms).

| Token | Value | Use |
|---|---|---|
| `motion-instant` | 80ms | Hover tint, focus ring appear, checkbox and switch state, chip select |
| `motion-fast` | 120ms | Button press feedback, reaction bloom scale, tooltip appear, icon toggle |
| `motion-base` | 180ms | List item entrance, message slide-in, popover and menu open, segmented control |
| `motion-moderate` | 240ms | Modal and dialog, toast, tab panel swap, page-level content settle |
| `motion-slow` | 320ms | Bottom sheet, badge card open, large surface reveal, drawer |
| `motion-signature` | 480 to 720ms | Reserved. Gate-code mint total, badge shimmer sweep, payment confirmation sequence |
| `motion-ambient` | 8000 to 16000ms | Non-blocking background glow drift only, never gates interaction |

Rule: routine interactive transitions use `instant` through `slow`. The `signature` band is spent at most once per flow. The `ambient` band is background only and is fully suppressed under reduced motion.

### 2.2 Easing tokens

Grounded in the Material Design 3 easing set (emphasized decelerate, emphasized accelerate, standard) and the interface rule that anything entering or exiting the viewport uses ease-out so it accelerates first and feels responsive, while ease-in is avoided for UI (Emil Kowalski; UX Collective, transition animations). CasaPro renames them to brand-legible tokens and, critically, includes no curve that overshoots.

| Token | cubic-bezier | Flutter Cubic | Use |
|---|---|---|---|
| `ease-enter` | `0.05, 0.7, 0.1, 1.0` | `Cubic(0.05, 0.7, 0.1, 1.0)` | Anything entering the screen: modals, sheets, list items, messages, popovers. Decelerates into place. |
| `ease-exit` | `0.3, 0.0, 0.8, 0.15` | `Cubic(0.3, 0.0, 0.8, 0.15)` | Anything leaving: dismiss, close, remove. Accelerates out. |
| `ease-standard` | `0.2, 0.0, 0.0, 1.0` | `Cubic(0.2, 0.0, 0.0, 1.0)` | On-screen state changes, color and tint, moves that stay in view. |
| `ease-glow` | `0.4, 0.0, 0.2, 1.0` | `Cubic(0.4, 0.0, 0.2, 1.0)` | Symmetric ease-in-out for glows, shimmer sweeps, and ambient drift only. |

There is deliberately no `ease-bounce`, no `elasticOut`, no `backOut`, no overshoot spring. That is the enforcement mechanism for the "nothing bounces" law: the curves that could bounce do not exist in the token set.

---

## 3. Spring versus tween: the house decision

Framer Motion offers duration-based tween curves and physics-based springs; springs feel tactile because they carry velocity, stiffness, and mass, but by default they overshoot and settle, which reads as bounce (Motion docs; Maxime Heckel, "animations that spark joy"). The CasaPro constraint that nothing bounces, combined with the requirement for exact web-and-Flutter parity, resolves this cleanly.

Recommendation: tween is the house default. Every entrance, exit, modal, list, toast, page transition, and success sequence is a duration token plus an easing token. This is predictable, it renders identically to a Flutter `Cubic` curve of the same four control points, and it can never overshoot.

Springs are permitted in exactly one category: gesture-following surfaces where a finger is dragging the element in real time, specifically bottom sheets, drag-to-dismiss cards, and swipe-to-reply in messaging. There, physics that track and release the finger feel better than a fixed duration. When a spring is used it must be critically damped so it never overshoots: in Framer Motion terms, a spring configured with bounce set to zero (or equivalently high damping relative to stiffness); in Flutter, prefer a curve-based simulation or a `SpringDescription` tuned to critical damping. Because these surfaces are gesture-driven, parity is judged by feel on release, not frame for frame, which is acceptable.

Everything that animates on its own, without a finger tracking it, is a tween. That single rule keeps the motion language honest and portable.

---

## 4. Choreography by surface

### 4.1 Page and route transitions

PLAYBOOK Section 8 specifies 200ms fade plus 12px rise. Adopt it as the routine transition for Inertia route changes and Flutter route pushes: outgoing content fades and drops 12px on `ease-exit`, incoming content fades in and rises 12px into place on `ease-enter`, total `motion-moderate` at 240ms with a short overlap so the screen is never blank. Do not slide whole pages horizontally as a default; horizontal slides read as native-app back-and-forward and fight the glass composition.

Shared-element transitions (a card that grows into its detail view) are powerful but costly and can jank over backdrop-filtered glass. Reserve them for at most one moment per surface: the badge card opening into the full badge, and an amenity tile opening into its booking detail. Everywhere else, cross-fade and rise.

### 4.2 Modals, dialogs, and popups

PLAYBOOK specifies GlassModal at scale 0.96 to 1 plus fade plus backdrop blur-in over 240ms. Refine the details:

- Panel: opacity 0 to 1 and scale 0.96 to 1 on `ease-enter`, `motion-moderate` (240ms). Starting at 0.96 rather than a smaller value follows the guidance to never scale up from near zero, which looks unnatural (Emil Kowalski).
- Backdrop: the scrim opacity fades in over the same 240ms. The backdrop blur should be a pre-rendered blurred layer whose opacity animates, not an animated blur radius, because animating backdrop-filter blur is a known jank source (see Section 8 performance rules).
- Transform origin: popovers, menus, and tooltips must scale from their trigger, not from center, so a code-actions menu grows out of its button (Emil Kowalski, origin-aware animations). Set the origin from the trigger geometry.
- Exit: opacity 1 to 0 and scale 1 to 0.98 on `ease-exit`, `motion-base` (180ms). Exits are shorter than entrances so dismissal feels immediate.

Bottom sheets (the mobile-web `Sheet` primitive and Flutter sheets) enter from the bottom edge on `ease-enter` at `motion-slow` (320ms), and are the one place a critically-damped drag spring is allowed for the interactive drag-to-dismiss.

### 4.3 List and table entrances

PLAYBOOK specifies staggered entrance at 30ms per item, capped at 8. Implement as: each item fades in and rises 8 to 12px on `ease-enter` at `motion-base` (180ms), with a 30ms stagger between items, and the stagger stops after the eighth item so the ninth onward appear together. The cap matters: staggering a long list delays content readiness and becomes fatiguing. On paginated or infinite lists, only the first page staggers; subsequent loads appear without stagger so scrolling never feels gated. Skeleton rows (Section 6) hold the layout before real rows arrive, so the stagger decorates arrival rather than masking latency.

### 4.4 Micro-feedback

- Button press: scale to 0.97 on active, returning on release, `motion-instant` (Emil Kowalski, scale buttons). Gold primary buttons additionally carry the sheen sweep already specified in PLAYBOOK Section 8; the sweep is an opacity-and-transform gradient pass on hover, not a color animation of the fill.
- Toggles, chips, switches: color and position on `ease-standard`, `motion-instant` to `motion-fast`. Nothing bounces into place.
- Toasts: fade and rise 8px on `ease-enter`, `motion-moderate`. Never bounce a toast in.
- Number tickers on money: count from previous to new value over 600 to 720ms on `ease-out`, rendered in the mono family (Spline Sans Mono or JetBrains Mono per PLAYBOOK). Tickers fire only on money values and only on a real value change, never on every re-render.

---

## 5. Success and signature moments

The brand allows exactly one signature moment per flow. The three below are the load-bearing ones; each is designed so the rest of its flow stays quiet.

### 5.1 Payment confirmation (the confetti moment)

This is the emotional peak of the money flow and the only place ConfettiOnce is permitted (PLAYBOOK Section 8: ConfettiOnce, payment success only). Sequence:

1. Processing: a small determinate-feeling jade spinner on the pay button, replacing the label. Short actions like payment are exactly where a spinner is correct rather than a skeleton (UI Deploy; Onething Design).
2. Resolve: the spinner morphs into a jade check that draws its stroke over roughly 360ms on `ease-enter`. The paid amount ticks to its final value in the mono font over 600ms.
3. Celebrate: a single ConfettiOnce burst of First Light gold and New Leaf jade particles, gravity-driven, no loop, roughly 1200ms total, firing exactly once. This is the whole flow's signature moment.
4. Haptics on Flutter: one medium-to-heavy impact at the moment the check completes.

Because confetti is spent here, the receipt screen, the wallet update, and the arrears recalculation that follow are silent, using only tickers and fades. Repeated confetti on every balance change would cheapen it and erode the fintech-grade calm; scarcity is what keeps it premium.

### 5.2 Gate-code minting (digit-by-digit, jade glow)

PLAYBOOK Section 8 calls this out explicitly: the code assembles digit-by-digit with a soft jade glow, and it should feel like minting. This is the signature moment of the access flow. Spec:

- Six digits stamp in sequence with a 90ms stagger. Each digit fades in and scales from 0.8 to 1.0 on `ease-enter` (starting at 0.8, not 0, per the never-from-zero rule), roughly 160ms per digit.
- As each digit lands, a New Leaf jade glow blooms behind it to peak and settles over about 300ms on `ease-glow`. The glow is the opacity of a pre-rendered jade halo layer, not an animated text-shadow blur radius, to protect frame rate.
- Total duration lands in the `motion-signature` band, roughly 6 times 90ms plus the final glow settle, near 700ms. Long enough to feel minted, short enough to respect the guard or resident waiting.
- The QR renders after the digits settle, fading in over `motion-base`.
- Haptics on Flutter: see Decision 2. Recommended default is a single medium impact at completion, with an optional very subtle per-digit selection tick that ships off by default.

### 5.3 Badge verification (gold seal, shimmer)

The Verifiable Resident Badge (M3) and its public verification page at `GET /v/{token}` need to communicate authenticity and liveness, which is a psychological job as much as a visual one. The badge is the diaspora and security trust artifact, so it earns a signature moment:

- On open, the BadgeCard reveals with the standard scale-and-fade, then a single gold specular shimmer sweeps diagonally across the estate seal over 600 to 900ms on `ease-glow`. The sweep is a masked gradient translating across the seal, transform and opacity only.
- While the badge is displayed, a slow, low-amplitude shimmer repeats roughly every 6 to 8 seconds to signal that this is a live, rotating credential and not a screenshot. This is ambient-band motion and is fully suppressed under reduced motion (a screenshot-static badge is the reduced-motion presentation).
- On the public verification page, the ACTIVE status carries a soft jade pulse (opacity breathing, no scale) and the gold seal draws in once. Photo, name, and estate remain still and legible; only the seal and status animate.
- Flutter adds the specified brightness boost on open and caches the last valid badge for gate dead zones; the shimmer must not run while the cached-offline badge is shown as stale, so liveness motion never implies freshness it cannot guarantee.

### 5.4 Where restraint beats spectacle

For a fintech-grade brand, calm is the premium signal. Concretely: money balances and statements update with tickers and fades, never confetti. Reconciliation, a moment PLAYBOOK's landing page even dramatizes, should resolve with a quiet jade check and a settling number, not a burst. Owner reports and the diaspora executive surface (M12) must feel executive, meaning still and typographic, with motion limited to gentle content settles. The rule of thumb: if a screen shows money someone is worried about, it moves less, not more.

---

## 6. Skeletons versus spinners

The evidence is consistent: skeleton screens are perceived as roughly 30 percent faster than spinners for identical real load times, feel about 20 percent faster, rate highest on user happiness, and cut bounce and abandonment, because they communicate structured progress rather than mere activity; spinners remain correct for short, discrete actions where a brief pause is expected, such as saving, authenticating, or processing a payment (Onething Design; UI Deploy; LogRocket; DEV Community).

CasaPro policy:

- Use skeletons for content-heavy surfaces: dashboards, invoice and payment lists, tickets, gate logs, amenity calendars, the badge wallet, message history, and any table. The `DataTable` primitive already specifies skeleton rows in PLAYBOOK Section 8; extend that pattern to cards and stat tiles. Skeletons are glass-toned blocks (a low-contrast fill over the mist surface) with an optional gentle shimmer sweep on `ease-glow`, roughly a 1200ms loop, low contrast so it stays quiet on dark glass.
- Use spinners only for short, bounded, in-place actions: the pay button, code generation, login, reveal-on-tap for WiFi passwords, and inline submit states. Prefer a jade circular indicator, sized to its context.
- Ban the full-page spinner on any data screen. A spinning circle over a blank dark panel is the worst tested option for both perceived speed and happiness.
- Under reduced motion and on the Gate Station sunlight or high-contrast mode, the skeleton shimmer stops and the skeleton is static; the layout placeholder still does its perceived-speed work without any moving highlight.

---

## 7. M14 community messaging motion

Addendum A specifies two micro-animations that the motion language must absorb: new-message slide-in at 180ms and a reaction bloom, both collapsing under reduced motion. Messaging is expected to be the highest-engagement surface, so its motion runs many times a day and must be especially cheap and especially calm; frequent animations fatigue users and should be minimal (Emil Kowalski).

- New-message slide-in: an incoming `MessageBubble` fades in and rises 8 to 12px on `ease-enter` at `motion-base` (exactly the 180ms Addendum A specifies). It maps directly to `motion-base`, so no new token is needed.
- Optimistic own-message send: the sender's bubble appears immediately at full position with slightly reduced opacity (about 0.6), then settles to full opacity over `motion-fast` when the server acknowledges. This gives the optimistic-send-with-reconciliation behavior Addendum A requires without a second entrance animation.
- Reaction bloom: because nothing bounces, the bloom is not a spring pop. The emoji scales from 0.8 to 1.0 over `motion-fast` (120ms) on `ease-enter`, while a small radial jade-or-gold glow blooms behind it and fades over about 300ms on `ease-glow`, and the count increments with a one-digit ticker. The glow, not an overshoot, supplies the delight. See Decision 5.
- Unread divider: the "new messages" line fades in on `ease-enter`; it never slides or bounces.
- Reduced motion: both the slide-in and the bloom collapse to a plain opacity fade at `motion-fast` or less, and the reaction glow is suppressed, exactly as Addendum A mandates.

---

## 8. Framer Motion and flutter_animate: parity and implementation notes

The goal is that a transition looks the same on Resident Web and the Flutter app. The mechanism is the shared token table in Section 2, consumed by both stacks, plus a short list of parity disciplines. No code is given here by policy; these are the implementation instructions.

### 8.1 Web (Framer Motion)

- Express every routine transition as a tween: a duration token and one of the four cubic-bezier easing tokens. This guarantees the curve matches Flutter's `Cubic` of the same control points.
- Set the global reduced-motion policy once at the app root using MotionConfig with reducedMotion set to user. This automatically disables transform and layout animations while preserving opacity and color animations, which is precisely the "collapse to opacity fade" behavior the brand wants, applied everywhere for free (Motion accessibility docs).
- Use the useReducedMotion hook for the bespoke cases the blanket policy cannot express: suppressing the ConfettiOnce burst, stopping the badge shimmer loop and ambient glow drift, setting number tickers to their final value instantly, and rendering the gate code fully assembled with a single fade instead of digit-by-digit.
- List stagger maps to a staggerChildren value of 0.03 seconds (30ms) with the cap enforced by only applying the stagger to the first eight children.
- Springs, only on the gesture-following sheets, use a spring configured with bounce set to zero so they cannot overshoot.

### 8.2 Mobile (flutter_animate)

- Set Animate.defaultDuration and Animate.defaultCurve to the CasaPro `motion-base` and `ease-enter` tokens, so any effect that omits its own values inherits the house defaults; per-effect delay, duration, and curve override where needed, and chained effects inherit from the prior effect (flutter_animate docs).
- Mirror the web effects with the package's built-ins: fade and slideY for entrances, shimmer for skeletons and the badge sweep, scale for the reaction bloom. Sequence the gate-code digits with the `.then()` convenience to reproduce the 90ms per-digit stagger and the glow settle.
- Provide the same four easing curves as Flutter `Cubic` constants (values in Section 2.2). Never use Curves.elasticOut, Curves.bounceOut, or Curves.easeInBack; they violate the no-bounce law.
- Reduced motion on Flutter reads MediaQuery disableAnimations and the platform accessibility flags, plus the app's own motion toggle (Decision 8); when set, gate the flutter_animate effects to fade-only and stop the badge and ambient loops.
- Haptics have no reliable web equivalent, so haptics are a Flutter-only enhancement (HapticFeedback light impact for selections, medium or heavy for payment success and code mint per PLAYBOOK Section 8). Parity across platforms is visual; document that haptics are additive on mobile, not a parity gap.

### 8.3 Performance disciplines that protect parity and glass

- Animate only opacity and transform (translate, scale). Never animate width, height, top, left, box-shadow blur, or backdrop-filter blur on an interactive path; these force layout or expensive raster and cause jank, which is worse over blurred glass. For glows and shadows, animate the opacity of a pre-rendered glow or shadow layer instead of its blur radius.
- The ambient emerald gradient and its jade and gold radial glows should be painted once (PLAYBOOK already mandates a pre-blurred ambient background for Flutter performance) and only their opacity or offset drifts in the `motion-ambient` band.
- Cap concurrent animations. The list stagger cap of 8, the single confetti burst, and the once-per-open badge sweep all exist partly to keep the frame budget clear on mid-range Android devices common in the Nigerian market.

---

## 9. The motion spec table (implement directly)

Every row lists element, trigger, duration token and value, easing token, and the reduced-motion fallback. The universal reduced-motion rule is opacity fade at `motion-fast` or less, with all loops, drifts, tickers-as-motion, confetti, and shimmer suppressed; the table names the specific fallback per element.

| Element | Trigger | Duration | Easing | Reduced-motion fallback |
|---|---|---|---|---|
| Route or page change | Navigate | `motion-moderate` 240ms (fade + 12px rise) | `ease-enter` in, `ease-exit` out | Opacity fade only, 120ms, no rise |
| GlassModal / dialog | Open | `motion-moderate` 240ms (scale 0.96 to 1 + fade + backdrop opacity) | `ease-enter` | Opacity fade only, no scale, no blur animation |
| GlassModal / dialog | Close | `motion-base` 180ms (scale 1 to 0.98 + fade) | `ease-exit` | Opacity fade only |
| Popover / menu / tooltip | Open | `motion-base` 180ms (scale from trigger origin + fade) | `ease-enter` | Opacity fade only |
| Bottom sheet | Open | `motion-slow` 320ms (rise from edge) | `ease-enter` | Opacity fade only, no rise |
| Bottom sheet | Drag dismiss | Gesture-tracked | Critically-damped spring, bounce 0 | Instant close on release, opacity fade |
| List / table item | First-page load | `motion-base` 180ms (fade + 8 to 12px rise), 30ms stagger, cap 8 | `ease-enter` | Opacity fade, no stagger, no rise |
| Skeleton placeholder | Loading | Shimmer sweep ~1200ms loop | `ease-glow` | Static skeleton, no shimmer |
| Inline spinner (pay, login, generate, reveal) | Pending | Continuous jade indicator | linear | Static indicator or "Working..." label |
| Button press | Active | `motion-instant` 80ms (scale to 0.97) | `ease-standard` | No scale, immediate state |
| Toggle / chip / switch | Change | `motion-instant` to `motion-fast` | `ease-standard` | Instant state change |
| Toast | Appear | `motion-moderate` 240ms (fade + 8px rise) | `ease-enter` | Opacity fade only |
| Money number ticker | Value change | 600 to 720ms count-up | ease-out | Set final value instantly |
| Payment success check | Success | ~360ms stroke draw | `ease-enter` | Static check appears, opacity fade |
| ConfettiOnce | Payment success only | ~1200ms single burst | gravity, no loop | Suppressed entirely |
| Gate-code mint (per digit) | Code generated | ~160ms per digit, 90ms stagger, ~700ms total | `ease-enter` + `ease-glow` glow | Full code appears at once, single fade, no glow |
| Gate-code QR | After digits settle | `motion-base` 180ms fade | `ease-enter` | Opacity fade only |
| Badge open shimmer | Badge opened | 600 to 900ms single gold sweep | `ease-glow` | No sweep, badge appears static |
| Badge liveness shimmer | Badge displayed | Ambient, ~6 to 8s loop | `ease-glow` | Suppressed; static badge |
| Public verify ACTIVE pulse | Verify page load | Ambient opacity breathe | `ease-glow` | Static ACTIVE state |
| Message slide-in (M14) | New incoming message | `motion-base` 180ms (fade + 8 to 12px rise) | `ease-enter` | Opacity fade only |
| Optimistic own message (M14) | Send | Instant at 0.6 opacity, settle `motion-fast` on ack | `ease-standard` | Instant at full opacity |
| Reaction bloom (M14) | React | `motion-fast` 120ms (scale 0.8 to 1) + ~300ms glow fade | `ease-enter` + `ease-glow` | Opacity fade only, no glow, no scale |
| Unread divider (M14) | New messages | `motion-base` fade | `ease-enter` | Opacity fade only |
| Ambient background glow | Always on | `motion-ambient` 8 to 16s drift | `ease-glow` | Suppressed; static gradient |

---

## 10. Anti-patterns to ban (enforced in review and QA)

1. Any bounce, elastic, or overshoot: no `ease-bounce`, no Framer spring with bounce above zero, no Curves.elasticOut, bounceOut, or easeInBack. This is the brand law made testable.
2. Animating backdrop-filter blur radius or box-shadow blur on interaction. Animate opacity of pre-rendered layers instead.
3. Full-page or full-panel spinners on data screens. Use skeletons.
4. Confetti anywhere except payment success, or firing it more than once per success. No confetti on booking confirmed, badge issued, or balance change.
5. Two signature moments competing in one flow. One per flow, everything else quiet.
6. Routine interactive transitions longer than 300ms. The `motion-signature` and `motion-ambient` bands are the only exceptions and are reserved.
7. Animating layout properties (width, height, top, left, margin). Use transforms.
8. Staggered lists beyond the 8-item cap, or stagger on paginated and infinite loads, or stagger that delays content readiness.
9. Toasts, chips, or menus that bounce or spring into place.
10. Number tickers on non-money values or on every re-render.
11. Auto-playing loops (shimmer, glow drift, badge liveness) that ignore reduced motion or cannot be stilled.
12. Popovers and menus scaling from center instead of from their trigger origin.
13. Different durations or curves for the same element type across web and Flutter. The token table is the single contract.
14. Horizontal page slides as a default route transition.

---

## 11. Decisions for the design-lead

Each decision below carries R2's recommended option and rationale. These are the choices the token table and the primitives depend on.

1. House default: spring or tween. Recommend tween (duration plus one of four cubic-bezier tokens) as the default for everything that animates on its own, with critically-damped, bounce-zero springs allowed only on gesture-following sheets and swipe-to-reply. Rationale: satisfies "nothing bounces," gives exact web-and-Flutter curve parity, and reads as predictable and fintech-calm.

2. Gate-code mint haptics. Recommend a single medium impact at code completion, with an optional very subtle per-digit selection tick shipped off by default and exposed as a setting. Rationale: six haptic buzzes feel gadgety and cheapen a premium moment; one confident tap at completion matches the "minted" feeling. Web has no haptics, so this is mobile-only polish, not a parity gap.

3. Confetti scope. Recommend confirming ConfettiOnce is restricted to payment success only, as PLAYBOOK states, and explicitly not used for badge issuance or booking confirmation (those use the badge shimmer and a jade check plus ticker respectively). Rationale: scarcity is what makes the one celebration feel earned and premium.

4. Page transition style. Recommend 200 to 240ms cross-fade plus 12px rise as the routine transition, reserving shared-element container transforms for exactly two places (badge card to full badge, amenity tile to booking detail). Rationale: shared-element transforms are costly and jank-prone over glass; using them everywhere would degrade performance on mid-range Android and dilute their impact.

5. Reaction bloom treatment. Recommend the glow-bloom (scale 0.8 to 1.0 plus a jade-or-gold radial glow that fades) rather than a scale-pop that overshoots. Rationale: delivers the "bloom" delight Addendum A wants while honoring the no-bounce law; the glow is the signature, not an overshoot.

6. Skeleton shimmer. Recommend a gentle, low-contrast shimmer sweep on dark glass by default, going static under reduced motion and on the Gate Station sunlight and high-contrast mode. Rationale: the shimmer buys perceived speed, but legibility for a guard in sunlight and for motion-sensitive users must win where they conflict.

7. Ambient background glow drift. Recommend on by default at very low opacity on a 12 to 16 second cycle, animating only opacity and offset of a pre-rendered glow layer, and off under reduced motion, on low-end devices, and on the Gate Station. Rationale: supplies the "living glass" ambiance PLAYBOOK's landing brief wants without threatening frame rate or accessibility.

8. App-level motion toggle. Recommend shipping a "Reduce motion" setting in both web and Flutter that defaults to the OS preference but can be overridden per user (Framer reducedMotion, Flutter equivalent). Rationale: the audience spans ages 22 to 75 and a wide device range including diaspora owners on varied hardware; giving explicit control is both an accessibility and a trust gesture, and it costs almost nothing on top of the OS-preference plumbing already required.

---

## Sources

- Material Design 3, Easing and duration tokens and specs: https://m3.material.io/styles/motion/easing-and-duration/tokens-specs
- Material Design 3, Motion overview specs: https://m3.material.io/styles/motion/overview/specs
- MDN Web Docs, prefers-reduced-motion: https://developer.mozilla.org/en-US/docs/Web/CSS/@media/prefers-reduced-motion
- Motion (Framer Motion), Accessibility and reduced motion guide: https://motion.dev/docs/react-accessibility
- Motion (Framer Motion), MotionConfig: https://motion.dev/docs/react-motion-config
- Maxime Heckel, Guide to creating animations that spark joy with Framer Motion: https://blog.maximeheckel.com/posts/guide-animations-spark-joy-framer-motion/
- Emil Kowalski, 7 practical animation tips: https://emilkowal.ski/ui/7-practical-animation-tips
- flutter_animate package documentation: https://pub.dev/packages/flutter_animate
- flutter_animate Animate class API: https://pub.dev/documentation/flutter_animate/latest/flutter_animate/Animate-class.html
- Michael Villar, Improve the payment experience with animations: https://medium.com/bridge-collection/improve-the-payment-experience-with-animations-3d1b0a9b810e
- illustration.app, Stripe's Payment UX, why it is the gold standard: https://www.illustration.app/blog/stripe-payment-ux-gold-standard
- Onething Design, Skeleton Screens vs Loading Spinners, when to use each: https://www.onething.design/post/skeleton-screens-vs-loading-spinners
- UI Deploy, Skeleton Screens vs Spinners, optimizing perceived performance: https://ui-deploy.com/blog/skeleton-screens-vs-spinners-optimizing-perceived-performance
- LogRocket, Skeleton loading screen design, improving perceived performance: https://blog.logrocket.com/ux-design/skeleton-loading-screen-design/
- Parachute Design, UX animation best practices: https://parachutedesign.ca/blog/ux-animation/
