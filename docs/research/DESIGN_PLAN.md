# CasaPro OS Design Plan (B7)

Author: design-lead. This plan turns the binding brief (SYNTHESIS.md, R1, R2, R3)
into build decisions. Self-critique against the role floor follows each section.
No em dashes anywhere.

## 1. Palette application

The locked palette (PLAYBOOK 1, app.css `@theme`) is applied by role, not by
taste:

- Abyss, canopy, canopy-2: the ambient field and every solid dark surface. The
  field is abyss to canopy-2 with a canopy midpoint, two drifting glows (jade
  10-14% upper-left, gold 8-10% lower-right).
- Porcelain: primary text everywhere. It is the only body text color that clears
  AA over the brightest gradient zone (7.19:1 worst case, R1 Section 2).
- Gold-soft: secondary text on glass (5.20:1 worst case, still AA body).
- Gold: primary action fills (ink label, 8.10:1), headings 20px+ bold, seals,
  focus ring. Never body text on glass.
- Jade: positive state fills and glows, gate-code mint glow, ACTIVE verdict.
  Never body text on glass.
- Amber: pending and offline staleness. Never body text on glass.
- Coral: destructive fills and error borders/icons. Never text on glass, ever.

The accent-text policy is not a guideline, it is encoded: `AmountText`,
`StatusChip`, and the `textOnGlass` token helpers do not expose gold/jade/amber
for body text on glass, and coral text on glass is impossible to express. This
satisfies SYNTHESIS 1.3 and 3.1: misuse is structurally impossible.

Self-critique: the risk is a feature builder reaching past the primitives with a
raw `text-cp-gold` class on paragraph text. Mitigation: the accent utilities
exist for fills and 20px+ headings, and the styleguide + b7 checklist document the
rule; a lint-level guard is a follow-up (noted in REQUESTS as a future gate).

## 2. Type scale

Fraunces (display, variable) for money totals, headlines, badge names, verdicts,
used with restraint. Switzer (body/UI). Spline Sans Mono for codes, amounts, meter
readings. Fonts self-hosted via @font-face; binaries pending download (network
restricted at build time), so the system renders on the fallback stacks
(ui-serif, system-ui, ui-monospace) until the orchestrator supplies the woff2
files (REQUESTS filed). Because the families already name fallbacks, no surface
breaks.

Resident scale: 18px comfortable body default, 16px floor, honoring the A / A+ /
A++ control (`data-text-scale` on `<html>` scales the rem base). Gate scale: 20px
body floor, 32px+ codes and names, 48px+ verdicts, weight 700+.

Self-critique: Fraunces at display sizes over glass must stay porcelain or gold at
20px+ bold. The `AmountText size="display"` path renders porcelain (or tone), never
raw gold body. Cut decoration: I dropped a second display weight variant to keep
the type system to three roles.

## 3. Layout concept

One ambient field, painted once, behind every glass surface. Shells frame content
with tier-2 glass chrome (nav, headers) and tier-1 content cards, never nesting
blur. The gate shell abandons glass entirely for the opaque `gate` theme. The
console-density variant drops blur and reduces translucency on data-dense screens
while keeping brand identity through the field, hairlines, and type.

Signature-moment budget is one per flow: the styleguide and marketing each spend
exactly one (marketing: the living console fragment; styleguide is a catalog so it
demonstrates all, clearly labeled as a catalog, not a flow).

## 4. The one signature element

The living Estate Console fragment on the landing hero: a compact, looping,
transform/opacity-only vignette of the product doing real work (a payment
reconciling to a jade check, a gate code minting digit by digit, a badge
verifying). It is the proof and the demo in one, capped at a single tier-2 blur so
it stays smooth on mid-range Android (SYNTHESIS 2.4, 3.6). Under reduced motion it
resolves to the final state (reconciled, code shown, badge active) as three calm
stills.

Self-critique: the hero could easily become three competing animations. I
constrain it to a single choreographed loop with one focal transition at a time
(reconcile, then mint, then verify, staggered), never three simultaneous specular
effects. If it reads busy at 360px, it collapses to the stills the reduced-motion
path already defines.

## 5. Quality floor commitments

- Responsive to 360px: shells use a single-column collapse; the gate four-tile
  frame stacks to 2x2 then 1-column; tables scroll inside their own container.
- Keyboard focus visible: global `:focus-visible` gold 2px ring at 2px offset,
  never removed.
- Reduced motion: `MotionConfig reducedMotion="user"` at root plus an in-app
  toggle; all loops, confetti, tickers-as-motion, shimmer suppressed; presets
  collapse to opacity fades.
- AA over the real gradient: text tokens verified against R1 Section 2 measured
  ratios; scrim auto-applies on text-heavy tier 2/3 panels.
- Restraint: cut one decoration per screen. Cut list: a second glow pair on the
  marketing hero, a per-digit haptic tick default (off), a decorative divider
  under every StatCard (kept only the delta row).

## 6. Security posture (b7 checklist)

`SanitizedHtml` is the single rich-text path (allowlist sanitizer, links get
`rel="noopener noreferrer"`, non-http(s) hrefs stripped). No other
`dangerouslySetInnerHTML` exists. Toasts, empty states, and error surfaces render
server strings as text. `WifiCard`/`QrCard` never place a plaintext secret in the
DOM before reveal (empty `P:` segment on the base WiFi QR). `BadgeCard` suppresses
liveness and stamps staleness when offline. Theme and reduced-motion toggles set
attributes/classes, never inline style strings, so the nonce CSP holds with no
`unsafe-inline`. The waitlist form has a honeypot and never echoes submitted PII.
