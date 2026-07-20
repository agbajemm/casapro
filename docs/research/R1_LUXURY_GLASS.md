# R1: Luxury Glass and Premium Dark UI

Research wave R1 for CasaPro OS. Scope: how world-class products execute glassmorphism and premium dark UI without sacrificing readability or performance. Deliverable is a concrete, implementable glass specification (values, not vibes) tuned to the Canopy and First Light palette (PLAYBOOK Section 1), with web and Flutter parity, a sunlight-readable Gate Station variant, and the M14 community chat surface (ADDENDUM A) served by the same system.

Author stance: I treat glass as a scarce material, not a skin. The luxury signal in this category (Apple Liquid Glass, premium fintech, five-star hospitality apps) comes from restraint plus one signature moment, exactly as PLAYBOOK Section 8 already states. Everything below is engineered so a security guard can read a gate code in Lagos noon and a 75 year old resident can read her service charge on a phone at dusk.

---

## 1. What the best products actually do (findings)

### 1.1 Apple Liquid Glass (WWDC 2025) is the current reference, and its lesson is adaptivity, not transparency

Apple's Liquid Glass, announced June 2025, is built from three compositional layers stacked over the blur: a highlight layer (light casting and specular movement), a shadow layer (separates foreground from background), and an illumination layer (the flexible material body). The material "continuously adapts to background content, light conditions, and user interactions." Critically, Apple shipped a user-facing slider that moves the interface between clearer glass and more heavily tinted glass, and Apple itself increased opacity and frost between betas because the early transparent version failed legibility over bright content.

Two takeaways that drive our spec:

1. The premium feel is the light play (highlight rim, soft inner glow, motion-reactive specular), not the amount of see-through. We can and should raise fill opacity for legibility without losing the luxury read.
2. Adaptive contrast is not optional. A translucent panel that passes contrast over `--cp-abyss` can fail over a bright jade glow drifting behind it. The fix is a content-aware darkening scrim under text, which Apple approximates with vibrancy and which we implement explicitly.

Sources: Apple Newsroom Liquid Glass announcement; WWDC25 session 219 "Meet Liquid Glass"; CSS-Tricks "Getting Clarity on Apple's Liquid Glass"; Apple HIG Materials.

### 1.2 Nielsen Norman Group: glass earns its keep only with hierarchy and controlled backgrounds

NN/G's glassmorphism article is blunt: without a solid grasp of visual-design principles, or when overused, glassmorphism "can pose significant accessibility and usability challenges." Their worked examples run opacity at 90, 60, and 30 percent and blur at 0, 25, and 100 px, with the rule that busier backgrounds need more blur, not less. Their recommendation to verify contrast over the actual gradient (not a flat swatch) is exactly what Section 8 of the playbook already mandates. This validates our decision to publish measured numbers against the real ambient field below.

Source: Nielsen Norman Group, "Glassmorphism: Definition and Best Practices."

### 1.3 Accessibility teardowns converge on the same fixes

Axess Lab's accessibility review of frosted glass names the concrete failure (text over semi-transparent layers falls short of WCAG 2.2: 4.5:1 body, 3:1 large text and UI) and the concrete fixes: a semi-opaque fill or overlay behind text, never relying on blur alone for separation, resisting blur values of 20 px and higher for readability, and honoring both `prefers-reduced-motion` and `prefers-reduced-transparency`. This is the accessibility floor we bake into the primitive rather than leaving to feature teams.

Source: Axess Lab, "Glassmorphism Meets Accessibility."

### 1.4 Premium fintech dark UI (Revolut class) leans on gradient cards, disciplined accents, and micro-interaction, not heavy blur

The consistent read across Revolut and peer dark fintech systems is: dark surface hierarchy, gradient cards for depth, one or two saturated accents that pop on dark, color-coded categories, and sharp micro-interactions that make dense financial data feel effortless. Blur is used sparingly for overlays and navigation chrome, not as a wall-to-wall texture. That maps directly onto CasaPro: gold and jade are our two pop accents on the emerald dark, money surfaces get gradient elevation, and glass is reserved for floating chrome and modals.

Sources: getdesign.md Revolut design analysis; Goodface fintech interface roundup; industry dark-mode fintech surveys (2025 to 2026).

### 1.5 Sunlight and older-eye realities set a hard floor the glass cannot meet outdoors

Outdoor display research is unambiguous: perceived contrast is highest with a distinct change across boundaries, and the guidance is explicit that you should "get rid of shadows, fades, and gradients" for sun-tolerant UX, use bright objects on dark grounds, and maximize foreground-to-background contrast. Translucency is the enemy here. This is why the Gate Station cannot be glass; it needs an opaque, high-contrast variant (Section 8 below). Separately, residents span 22 to 75, and age-related vision loss compounds every contrast shortfall, so our default (non-gate) surfaces target AAA where the palette allows, not just AA.

Sources: Waysion and Topway sunlight-readable display guides; Callum Coe, "Industrial UX: Sunlight Susceptible Screens."

---

## 2. The measured truth: contrast on the real CasaPro glass

I computed WCAG 2.1 contrast ratios for palette text colors against the actual glass surface, which is `--cp-mist` (white at 10 percent) composited over the ambient gradient. I tested the three gradient stops so we know the worst case, which is glass sitting over the lightest partner, `--cp-canopy-2` (#12463A). All numbers are relative-luminance contrast ratios.

Effective glass surface (white 10% over base):
- over `--cp-abyss` #071E17 the surface is approx #20352E
- over `--cp-canopy` #0A2E23 the surface is approx #234339
- over `--cp-canopy-2` #12463A the surface is approx #2A594E (worst case, brightest)

Text on glass, contrast ratio by gradient position:

| Text token | over abyss | over canopy | over canopy-2 (worst) | Verdict |
|---|---|---|---|---|
| `--cp-porcelain` #F6F3EC | 11.77 | 9.80 | 7.19 | Passes AA and AAA body everywhere |
| `--cp-gold-soft` #E3CFA2 | 8.52 | 7.09 | 5.20 | Passes AA body everywhere; AAA except worst case |
| `--cp-gold` #C9A961 | 5.80 | 4.83 | 3.54 | Body AA fails over canopy-2; passes 3:1 large/UI everywhere |
| `--cp-jade` #2FBF8F | 5.57 | 4.64 | 3.40 | Same as gold: large/UI only over the bright zone |
| `--cp-amber` #E0A458 | 5.98 | 4.98 | 3.65 | Large/UI safe; not body over bright zone |
| `--cp-coral` #D96C5F | 3.89 | 3.24 | 2.37 | Fails body everywhere on glass; fails 3:1 over canopy-2 |

The rescue: a darkening scrim under text. Adding a black scrim inside the glass (under the text only) over the worst-case canopy-2 zone:

| Text token | scrim 15% | scrim 25% | scrim 35% |
|---|---|---|---|
| `--cp-porcelain` | 8.66 | 9.83 | 11.15 |
| `--cp-gold-soft` | 6.27 | 7.11 | 8.07 |
| `--cp-gold` | 4.27 | 4.84 | 5.49 |
| `--cp-jade` | 4.10 | 4.65 | 5.28 |

Reading of the data:

1. Porcelain and gold-soft are our workhorse text colors. They pass AA body over every part of the gradient with margin. Body copy, labels, and numbers on glass use porcelain; secondary text uses gold-soft.
2. Gold and jade are accent, not body. As pure text on glass over the bright gradient zone they only clear the 3:1 large/UI bar, not 4.5:1 body. Use them for headings 24px+ bold, icons, chips, and interactive glow, never for paragraph text on glass unless a 25% scrim is present (which lifts gold to 4.84 and jade to 4.65, both passing body).
3. Coral must never be text on glass. It tops out at 3.89 over the darkest zone and collapses to 2.37 over the bright zone. Error and overdue states on glass render as porcelain text with a coral icon and a coral 1px inner border or a coral-tinted solid chip, never coral text on the translucent fill. (This is banned anti-pattern 4.)

For reference, on solid (non-glass) surfaces the palette is generous: porcelain on abyss is 15.70, ink #10161A on gold is 8.10 (so gold buttons carry ink labels, not white), ink on porcelain is 16.45, ink on jade is 7.79, ink on amber is 8.35. These feed the Gate Station opaque variant.

---

## 3. Recommended glass specification (the values)

A three-tier elevation system. Blur radius rises with elevation but is capped at 24px, because both NN/G-adjacent guidance and the accessibility teardowns flag 20px+ as the zone where legibility and GPU cost both degrade, and 24px is the playbook's stated ceiling for the primary panel. Higher tiers buy separation through fill opacity, border, and shadow, not more blur.

### Tier 1: Inline glass (cards, stat tiles, list rows, message bubbles)

- Fill: white at 8% on dark (slightly leaner than `--cp-mist` so stacked cards do not muddy). Light mode: white at 55% over porcelain.
- Backdrop blur: 12px, saturate 130%.
- Border: 1px, `--cp-hairline` (white 15%) on the top and left, fading to white 6% on the bottom and right to fake a single top-left light source. If a single flat border is simpler, use white 12%.
- Shadow: 0 2px 12px rgba(0,0,0,0.25).
- Radius: 16px.
- Text: porcelain primary, gold-soft secondary. No scrim needed at this fill over the standard gradient because cards sit low in the ambient field where contrast is already 9.8:1+.

### Tier 2: Floating glass (nav bars, toolbars, sticky headers, the Composer bar, dropdowns, popovers)

- Fill: `--cp-mist` (white 10%). Light mode: white 60%.
- Backdrop blur: 20px, saturate 140%.
- Border: 1px `--cp-hairline`, plus a 1px inset top highlight at white 20% (the specular rim that reads as "glass," lifted from the Liquid Glass highlight layer).
- Shadow: 0 8px 32px rgba(0,0,0,0.35).
- Radius: 20px.
- Text: porcelain and gold-soft. If any accent text (gold/jade) appears as a label here, gate it behind the 25% scrim rule or size it 20px+ bold.

### Tier 3: Modal and sheet glass (GlassModal, mobile Sheet, GlassPanel elevation 3, badge card)

- Fill: white 14% (heavier, because a modal must dominate what it covers). Light mode: white 72%.
- Backdrop blur: 24px, saturate 140%. This is the ceiling. Do not exceed.
- Border: 1px `--cp-hairline` with the inset top highlight at white 22%.
- Shadow: 0 16px 48px rgba(0,0,0,0.45), plus a wide ambient 0 4px 24px rgba(0,0,0,0.30).
- Radius: 24px.
- Backdrop scrim behind the modal: a full-screen abyss overlay at 45% opacity with its own 8px blur-in over 240ms (matches the playbook GlassModal timing), so the page behind reads as pushed back.
- Text scrim: for any text-heavy modal body, paint a linear gradient scrim inside the panel from black 0% at the top to black 22% behind the densest text block. This guarantees body AA even if a bright ambient glow drifts under the modal.

### Universal glass rules (all tiers)

- Motion: panels enter with the playbook motion (200ms fade + 12px rise for pages, modal scale 0.96 to 1 + fade + backdrop blur-in over 240ms). Easing is a single shared ease-out curve, cubic-bezier(0.22, 1, 0.36, 1), which decelerates cleanly and never overshoots (nothing bounces, per Section 8). Reduced motion collapses all of this to a pure opacity fade.
- Specular signature: the top inset highlight is the one flourish that reads as glass. On the badge card and the gate-code mint moment only, allow a slow specular sweep (a 20% white diagonal gradient that travels across the surface once over ~1.2s on reveal). Everywhere else the highlight is static. This preserves "one signature moment per flow."
- Never nest glass inside glass. A tier-1 card inside a tier-2 panel inside a tier-3 modal composites three blurs and three fills and turns to mud (and triples GPU cost). When a glass surface sits on another glass surface, the inner element drops its blur and becomes a plain translucent fill (white 6% flat) with only a hairline border. (Banned anti-pattern 1.)

---

## 4. The ambient gradient background (paint it once)

The luxury comes from the field behind the glass, so it deserves precision, but it must be cheap.

- Base: a vertical or diagonal linear gradient from `--cp-abyss` #071E17 (top) to `--cp-canopy-2` #12463A (bottom), with `--cp-canopy` #0A2E23 as the midpoint stop so the transition is not a straight interpolation.
- Ambient glows: exactly two large radial glows, not more. One jade glow (`--cp-jade` at 10 to 14% opacity, radius roughly 45% of viewport) upper-left, one gold glow (`--cp-gold` at 8 to 10% opacity, radius roughly 40%) lower-right. These are the "slow-drifting jade/gold radial glows at low opacity" the playbook calls for.
- Drift: each glow translates on a very slow loop (60 to 90s per cycle, 4 to 8% of viewport travel) with an ease-in-out sine feel. This is the only always-on motion. It pauses under `prefers-reduced-motion`.
- Grain: an optional 2 to 3% opacity noise texture over the gradient kills banding on cheap Android panels and OLED phones. This is a static PNG or a single SVG turbulence, not a live filter.

Cost discipline: the gradient plus glows plus grain render into a single background layer. On web, put them on one fixed-position element with `will-change: transform` only on the two glow nodes. On Flutter, this is the pre-blurred, painted-once ambient scaffold the playbook already specifies (Section 8, F1 parity). Do not recompute it per frame.

Watch the worst case: because the glows brighten local zones, any glass panel that can float over a glow (nav bar, toast, modal) must use the scrim rule for accent text. The measured jump from 9.8:1 to as low as 3.4:1 for jade text happens exactly where a glow sits behind the panel.

---

## 5. Performance traps and their fixes (web)

Backdrop blur is the single most expensive thing in this design language. The failure modes are well documented and predictable.

Trap 1, blur radius scaling. GPU cost of `backdrop-filter: blur()` rises fast with radius; guidance across the field puts the practical ceiling around 20px and warns that higher values raise GPU workload sharply. Fix: our tiers cap at 24px and only the modal (one at a time) uses it. Cards use 12px.

Trap 2, layer explosion. Cost multiplies with the number of simultaneously blurred elements; mobile handles only a few well, and lists of blurred rows are the classic killer (the shadcn/ui issue #327 and the Firefox bug 1718471 are both this). Fix: never put `backdrop-filter` on list items or table rows. A list of message bubbles or gate logs uses flat translucent fills (white 6 to 8%, no blur) inside one blurred container. Only the container chrome blurs. This is also why M14 message bubbles (Section 9) are non-blurred by default.

Trap 3, blur re-rendering on scroll. A backdrop blur re-samples the content behind it every frame it moves or the content moves. Fix: keep blurred surfaces on the compositor. Promote them with `transform: translateZ(0)` (or `will-change: backdrop-filter` used sparingly, not globally), and keep the ambient background on its own fixed layer so a scrolling list underneath a fixed blurred nav bar does not force a full re-raster of the page. Avoid animating any property on a blurred element other than transform and opacity.

Trap 4, blurring huge areas. A full-viewport backdrop blur is the most expensive possible case. Fix: the ambient field is never blurred live; it is painted pre-blurred. Only bounded chrome (bars, cards, modals) carries `backdrop-filter`.

Trap 5, honoring user settings for free performance. `prefers-reduced-transparency` and Reduce Transparency (OS level) should swap glass fills for near-opaque solids (fill raised to 92 to 96% of the equivalent solid, blur dropped to 0). This is both an accessibility win and a performance escape hatch on weak devices. Ship it in the primitive.

Budget rule of thumb to enforce in code review: at most one tier-3 blur and no more than three tier-2 blurs composited at once on screen. Tier-1 cards render with blur only when fewer than roughly 6 are simultaneously visible; beyond that, the primitive auto-degrades card blur to a flat translucent fill (the eye cannot resolve blur on small dense tiles anyway).

---

## 6. Flutter parity notes

Flutter's `BackdropFilter` is the direct analog of `backdrop-filter` and is "relatively expensive, especially if the filter is non-local, such as a blur." Multiple `BackdropFilter` widgets with `ImageFilter.blur` inside a `ListView` degrade badly, and the Impeller engine (now default on iOS and Android) has shown blur backdrop regressions versus the old Skia backend (flutter issues #32804, #126353). Concrete parity rules for F1:

1. Paint the ambient field pre-blurred, once. The gradient, the two glows, and the grain are composited into a single background image or a `CustomPainter` scaffold painted once, exactly as the playbook says. The glows animate by translating a cached layer, not by re-running a blur.

2. Use `ImageFiltered`, not `BackdropFilter`, whenever you are blurring your own content rather than live content behind a panel. gskinner's rendering guide is explicit: `ImageFiltered` "will usually give you the same visual effect, but render noticeably faster." Since our glass sits over a static painted field, most surfaces do not actually need to sample live content, so a pre-blurred backing plus a translucent fill and border reproduces the look for a fraction of the cost. Reserve true `BackdropFilter` for the rare case where live moving content must show through (for example a modal over an animating screen).

3. Group unavoidable backdrop filters with a shared `BackdropKey`. The Flutter engine can combine multiple backdrop filters that share a common `BackdropKey` into a single rendering operation, cutting the overhead of several blurs in a scene. Use one key per screen for the chrome that genuinely needs live blur.

4. Wrap blurred surfaces in `RepaintBoundary` so a blur does not re-rasterize when unrelated siblings repaint. Keep blur regions as small as possible (bounded chrome, not full screens).

5. Match the tokens exactly (`mobile/lib/design/`): same fill opacities (8/10/14%), same hairline (white 15%), same radii (16/20/24), same shadow recipes, same durations, same ease-out curve via `flutter_animate`. Blur sigma to CSS-px mapping: Flutter `ImageFilter.blur` sigma is roughly CSS blur radius divided by 2, so a 24px CSS blur is about sigma 12, 20px is about sigma 10, 12px is about sigma 6. Pin these in the design tokens so web and mobile match visually.

6. Badge brightness boost and haptics on code mint and payment success stay as specified; the badge card is the one place a true live specular sweep is worth the cost, and it is short-lived.

---

## 7. The Gate Station sunlight variant (opaque, not glass)

The Gate Station (`/console/gate`) is a tablet used by a security guard, often outdoors in direct Lagos sun, sometimes by low-literacy staff, sometimes in a gate dead zone offline. Sunlight research is decisive: translucency and gradients destroy outdoor legibility, and the fix is maximum boundary contrast with bright objects on dark grounds. Therefore the Gate Station does not use glass at all. It uses a dedicated opaque high-contrast theme, toggleable (the playbook's high-contrast mode toggle), and it should be the default when the device reports high ambient brightness if that signal is available.

Gate Station spec:

- Surfaces: solid, not translucent. Panels are solid `--cp-canopy` #0A2E23 or `--cp-abyss` #071E17. Zero backdrop blur. Zero ambient glow. Flat fills only, because gradients reduce perceived contrast outdoors.
- Text: porcelain #F6F3EC on the dark solids (measured 15.70 on abyss, 9.65 on canopy-2), which clears AAA with huge margin and survives glare and reflection.
- Primary actions: gold #C9A961 solid buttons with ink #10161A labels (contrast 8.10), large. This is the "bright object on dark background" the research prescribes.
- Status semantics carry maximum contrast: verified/allow uses jade #2FBF8F fill with ink label (7.79); pending uses amber #E0A458 with ink (8.35); deny/blocklist uses coral #D96C5F with porcelain label (3.03, which clears 3:1 large/UI; pair with a bold icon and the word, never color alone). All three also carry a text label and an icon so a color-blind or low-literacy guard reads shape and word, not hue.
- Type scale: giant. Minimum 20px body, 32px+ for codes and names, and the verification result (ALLOW / CHECK / DENY) rendered at 48px+ in Fraunces or heavy Switzer. Codes use the mono face at large size with generous tracking.
- Touch targets: 64px minimum here (above the 44px app floor), because the guard may wear gloves and works fast.
- Motion: minimal. The plate-glance and code-verify results snap in with a fast 120ms fade, no rise, no blur transition. The one exception is the allow state getting a brief jade pulse so a positive read is unmistakable at a glance.
- Offline: the last valid badge and latest access codes are cached and clearly timestamped (parity with Flutter offline rule), rendered on the same opaque theme so a dead-zone gate still works.

This variant is a separate theme in the design tokens (a `gate` theme flag), not a set of per-component overrides, so it stays consistent and QA can assert it in one place.

---

## 8. M14 community chat glass treatment (ADDENDUM A)

M14 is expected to be the highest daily-engagement surface, so its glass choices decide the performance ceiling of the whole app. The governing constraint is Section 5 trap 2: a scrolling list of blurred bubbles is the worst case for backdrop blur on both web and Flutter. Therefore chat bubbles are not blurred glass.

- Chat scaffold: the standard ambient field, painted once, scrolls behind a tier-2 blurred top bar (channel header) and a tier-2 blurred bottom Composer bar. Only these two pieces of chrome blur. The message list between them does not.
- Received bubbles (`MessageBubble`, received variant): flat translucent fill white 8%, 1px hairline, radius 16px (18px with one squared corner toward the sender for the "tail" read), no backdrop blur. Text porcelain, timestamp gold-soft at 12px.
- Sent bubbles: a subtle solid-ish gradient from `--cp-canopy-2` to `--cp-canopy` (a gentle elevation the eye reads as "mine"), ink-adjacent porcelain text, no blur. Keeping sent bubbles gradient-solid rather than glass both distinguishes them and removes blur cost from the most frequent element.
- System messages (broadcast bridge pins, join/leave): centered, no bubble, gold-soft text on a faint white 5% pill, no blur.
- Reaction bar and reply-quote snippet: flat white 6% fills, hairline, no blur.
- Composer bar: tier-2 glass (blur 20px) because it is fixed chrome and benefits from the content scrolling softly behind it; its attachment and mention popover are tier-2 glass as well but appear one at a time.
- Unread divider: a thin jade hairline with a small jade-glow label, animating in with the new-message slide (180ms per Addendum). Reduced motion collapses to a fade.
- Contrast: bubble text is porcelain (7.19:1 worst case, safe). Mentions of the current user get a gold-soft highlight pill (not gold text on glass, which would fail body over a glow). @everyone system lines use gold-soft, sized 16px+.

Net effect: the chat looks like glass (blurred header and composer, translucent bubbles, ambient field) while only ever compositing two live blurs, so it scrolls at 60fps on a mid-range Android and on Flutter with Impeller.

---

## 9. Five banned anti-patterns

1. Nested glass (glass on glass on glass). Never composite a blurred surface inside another blurred surface inside a third. It muddies contrast and triples GPU cost. Inner surfaces drop blur and become flat translucent fills.
2. Blur on list items. Never put `backdrop-filter` or `BackdropFilter` on repeating rows (message bubbles, gate logs, transaction lists, table rows). Blur belongs to bounded chrome only. Lists use flat translucent fills inside one blurred container, or no blur at all.
3. Blur above 24px. The primary panel ceiling is 24px; nothing exceeds it. Higher blur buys no luxury, only GPU heat and legibility loss. Elevation is bought with fill, border, and shadow, not more blur.
4. Coral (or any saturated accent) as body text on glass. Coral tops out at 3.89:1 and falls to 2.37:1 over a bright glow. Errors and overdue states on glass are porcelain text plus a coral icon or coral border or a solid coral chip, never coral text on translucency. The same rule caps gold and jade as text: accent sizes 20px+ bold or scrimmed, never body paragraphs.
5. Live-blurred full-screen backgrounds and unscrimmed text over drifting glows. Never run `backdrop-filter` across the whole viewport; the ambient field is painted pre-blurred, once. And never place body text on a floating glass panel that can drift over a jade or gold glow without the darkening scrim, because that is exactly where measured contrast collapses below AA.

---

## 10. Decisions for the design-lead (each with a recommendation)

Decision 1: Fill opacity ladder. Options: (a) uniform 10% `--cp-mist` on every tier, (b) a rising ladder 8/10/14% by elevation. Recommendation: (b) the ladder. It gives real depth separation and lets modals dominate, and it keeps card stacks from muddying. Rationale: uniform fill makes elevation illegible and forces heavier shadows to compensate.

Decision 2: Blur ceiling. Options: (a) 24px as playbook states, (b) push modals to 30 to 40px for a heavier frost. Recommendation: (a) hold at 24px. Rationale: every performance and accessibility source flags 20px+ as the degradation zone; 24px is already generous, and modals get their dominance from fill (14%) and scrim, not more blur.

Decision 3: Accent text policy. Options: (a) allow gold/jade text freely, (b) restrict gold/jade to 20px+ bold or scrimmed, porcelain/gold-soft for everything else. Recommendation: (b), enforced in the type and color tokens so feature teams cannot misuse it. Rationale: the measured 3.4 to 3.5:1 for gold and jade over the bright gradient fails body AA; this is not a judgment call, it is the math.

Decision 4: Text scrim mechanism. Options: (a) a global darkening overlay under all glass, (b) a per-panel gradient scrim applied only to text-heavy tier-2 and tier-3 surfaces, (c) rely on vibrancy-style tricks only. Recommendation: (b), a black 0 to 22% top-to-text gradient scrim baked into the GlassPanel primitive, auto-enabled when the panel contains body text. Rationale: it fixes the worst case (panel over a glow) at near-zero cost and keeps clean cards fully translucent where contrast is already safe.

Decision 5: Gate Station theme. Options: (a) a darker glass variant, (b) a fully opaque high-contrast non-glass theme. Recommendation: (b), a dedicated opaque `gate` theme with solid fills, no blur, no gradient, giant type, 64px targets, ink-on-gold buttons. Rationale: sunlight research is unanimous that translucency and gradients kill outdoor legibility; glass is the wrong material for a gate in the sun, full stop.

Decision 6: Flutter blur strategy. Options: (a) mirror web with `BackdropFilter` everywhere, (b) pre-blurred painted field plus `ImageFiltered` for owned content, reserving `BackdropFilter` for the rare live-content case, grouped by `BackdropKey`. Recommendation: (b). Rationale: `BackdropFilter` is the documented Impeller performance trap; since our field is static, `ImageFiltered` over a pre-blurred backing gives the same look far cheaper and keeps mid-range Android at 60fps.

Decision 7: Reduce-transparency handling. Options: (a) ignore it, (b) swap glass for near-opaque solids under `prefers-reduced-transparency` and OS Reduce Transparency, doubling as a low-power fallback. Recommendation: (b), shipped in the primitive. Rationale: it is an accessibility obligation for our 22-to-75 resident range and a free performance escape hatch on weak devices.

Decision 8: Specular signature scope. Options: (a) animate specular highlights on all glass, (b) static highlight rim everywhere plus a one-shot specular sweep only on the badge card and the gate-code mint. Recommendation: (b). Rationale: preserves the playbook's "one signature moment per flow" and avoids always-on GPU cost, while still delivering the Liquid-Glass light play where it matters most (the badge is the brand's proof-of-membership artifact).

---

## Appendix: source list

- Apple Newsroom, "Apple introduces a delightful and elegant new software design" (Liquid Glass), June 2025.
- Apple Developer, WWDC25 session 219, "Meet Liquid Glass"; Apple HIG, "Materials."
- CSS-Tricks, "Getting Clarity on Apple's Liquid Glass."
- Nielsen Norman Group, "Glassmorphism: Definition and Best Practices."
- Axess Lab, "Glassmorphism Meets Accessibility: Can Frosted Glass Be Inclusive?"
- gskinner blog, "Flutter Rendering Optimization Tips" (ImageFiltered vs BackdropFilter, RepaintBoundary).
- Flutter API docs, BackdropFilter class; flutter/flutter issues #32804, #126353 (Impeller blur regressions), #327 shadcn-ui (backdrop-filter list cost); Mozilla bug 1718471 (many-element backdrop-filter lag).
- getdesign.md Revolut design analysis; Goodface fintech interface roundup; 2025 to 2026 dark-mode fintech surveys.
- Waysion and Topway sunlight-readable display guides; Callum Coe, "Industrial UX: Sunlight Susceptible Screens."
- WCAG 2.1/2.2 contrast thresholds (4.5:1 body, 3:1 large text and UI). Contrast ratios in Section 2 computed by the author against the actual `--cp-mist` glass surface over the Section 1 ambient gradient stops.
