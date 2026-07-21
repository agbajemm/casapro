# CasaPro OS Design System (B7)

Owner: design-lead. This is the binding primitive inventory. Builders B1-B9 build
against these names and props and reconcile here. Import everything from the
barrel:

```ts
import { CasaButton, GlassPanel, AmountText, useTheme } from '@/design';
```

Rules that the system enforces so misuse is impossible (SYNTHESIS 3):

- No raw hex in feature code. Colors come from Tailwind `cp-*` utilities or tokens.
- No raw durations or easing curves. Use motion presets or `motion` tokens.
- Accent text policy is encoded: gold, jade, amber body text on glass is not
  expressible through primitives. Porcelain is primary text, gold-soft secondary.
  Coral is never text on glass (icon, border, or solid chip only).
- Glass blur is a fixed enum (tiers 1, 2, 3). Nothing exceeds 24px.
- The only legal rich-text renderer is `SanitizedHtml`. `dangerouslySetInnerHTML`
  appears nowhere else.

---

## Themes and providers

### `DesignProvider`
Wrap the app once (already wired in `app.tsx`). Provides theme, density, text
scale, reduced-motion, toast, and Framer `MotionConfig reducedMotion="user"`.

Props: `children`, `defaultTheme?: 'dark' | 'light' | 'gate'` (default `'dark'`).

### `useTheme()`
Returns:
- `theme: 'dark' | 'light' | 'gate'`, `setTheme(t)`
- `density: 'comfortable' | 'compact'`, `setDensity(d)`
- `textScale: 'A' | 'A+' | 'A++'`, `setTextScale(s)` (resident type control)
- `reduceMotion: boolean`, `setReduceMotion(b)` (in-app override of OS preference)

Theme is applied as `data-theme` / `data-density` / `data-text-scale` attributes
on `<html>` plus the `.dark` / `.light` class. No inline styles (CSP-safe).

### `AmbientField`
The painted-once emerald gradient field with two drifting radial glows (jade
upper-left, gold lower-right) and optional grain. Fixed layer, transform/opacity
only, drift suppressed under reduced motion. Not rendered in the `gate` theme.

Props: `grain?: boolean` (default true), `className?`.

---

## Tokens (`@/design/tokens`)

- `colors` : the `cp-*` hex map plus `textOnGlass` policy helpers.
- `glass` : `{ tier1, tier2, tier3 }`, each `{ fill, blur, radius, shadow }`.
- `motion` : `{ duration, easing }`. Durations `instant 80, fast 120, base 180,
  moderate 240, slow 320, signature 600, ambient 12000` (ms). Easings
  `enter, exit, standard, glow` as `[x1,y1,x2,y2]` cubic-bezier arrays. No curve
  overshoots.
- `type` : font families and the resident type scale (18px comfortable body, 16px
  floor) plus gate scale.
- `spacing` : 4px base spacing scale.
- `themes` : theme and density descriptors.

---

## Motion (`@/design/motion`)

Named Framer Motion presets implementing the R2 Section 9 table verbatim. Each is
a `{ initial, animate, exit, transition }` variant object or a factory.

- `pageTransition`, `modalMotion`, `sheetMotion`, `popoverMotion(origin?)`,
  `listContainer` (30ms stagger, cap 8), `listItem`, `toastMotion`,
  `buttonPress`, `reactionBloom`, `messageSlideIn`, `unreadDividerMotion`,
  `skeletonShimmer`, `badgeSweep`, `badgeLiveness`, `gateCodeDigit(index)`,
  `verifyPulse`.
- `useMotionPreset(preset)` : returns the preset or its reduced-motion collapse
  (opacity fade) based on `useTheme().reduceMotion` and the OS preference.

No spring with `bounce > 0` is exported. The four easing tokens are the only
curves available.

---

## Lib (`@/design/lib`)

- `cn(...classes)` : class name join (clsx-style, no dependency).
- `formatKobo(kobo, opts?)` : integer kobo to display string. `opts`:
  `{ currency?: 'NGN' | 'USD', rate?: number, showSymbol?: boolean, signed?: boolean }`.
  USD requires `rate` (kobo per USD stored per report); returns rate-stamped value.
- `sanitizeHtml(dirty)` : allowlist sanitizer (the engine behind `SanitizedHtml`).
- `useAppReducedMotion()` : boolean, OS preference OR in-app override.

---

## Primitives (`@/design`)

Every primitive is rendered in every state at `/styleguide`.

### Surfaces
| Primitive | Key props |
|---|---|
| `GlassPanel` | `tier?: 1\|2\|3` (1), `as?`, `scrim?: boolean\|'auto'` ('auto'), `inset?: boolean` (nested glass drops blur to flat fill), `interactive?: boolean`, `className`, `children` |
| `GlassModal` | `open: boolean`, `onClose: () => void`, `title?`, `size?: 'sm'\|'md'\|'lg'` ('md'), `children`, `footer?`, `dismissable?: boolean` (true) |
| `Sheet` | `open`, `onClose`, `title?`, `side?: 'bottom'` ('bottom'), `children` |

### Data and money
| Primitive | Key props |
|---|---|
| `StatCard` | `label`, `value: ReactNode`, `delta?: { value: string; direction: 'up'\|'down'\|'flat' }`, `icon?`, `hint?`, `tone?: 'neutral'\|'positive'\|'warning'\|'critical'` ('neutral'), `loading?` |
| `AmountText` | `kobo: number`, `currency?: 'NGN'\|'USD'` ('NGN'), `rate?: number`, `size?: 'sm'\|'md'\|'lg'\|'display'` ('md'), `tone?: 'default'\|'positive'\|'negative'`, `signed?: boolean`, `ticker?: boolean` (animate count on change) |
| `StatusChip` | `label: string`, `tone: 'positive'\|'pending'\|'critical'\|'neutral'\|'info'`, `icon?` (default per tone), `solid?: boolean`, `size?: 'sm'\|'md'` ('md'). Always color + icon + word, never color alone. |
| `DataTable` | `columns: Column<T>[]`, `rows: T[]`, `rowKey: (r) => string`, `loading?`, `density?: 'comfortable'\|'compact'`, `selectable?`, `selectedKeys?: string[]`, `onSelectionChange?`, `bulkActions?: ReactNode` (persistent bar), `stickyFirstColumn?: boolean` (true), `emptyState?`, `sort?`, `onSort?`. `Column<T> = { key; header; render?; align?; sortable?; width?; sticky? }` |
| `Timeline` | `items: { id; title; time?; description?; tone?; icon? }[]` |

### Controls
| Primitive | Key props |
|---|---|
| `CasaButton` | `variant?: 'primary'\|'positive'\|'destructive'\|'ghost'` ('primary'), `size?: 'sm'\|'md'\|'lg'\|'gate'` ('md'), `loading?`, `icon?`, `iconRight?`, `fullWidth?`, `href?` (renders Inertia Link), plus native button props. Gold primary carries the sheen sweep; press scale 0.97. |
| `Field` | `label`, `name`, `value`, `onChange`, `type?`, `error?`, `hint?`, `required?`, `icon?`, `multiline?`, `autoComplete?`, `inputMode?`, `disabled?`. Floating label. |
| `SelectField` | `label`, `name`, `value`, `onChange`, `options: { value; label }[]`, `error?`, `hint?`, `required?` |
| `OtpField` | `length?: number` (6), `value`, `onChange`, `onComplete?`, `autoFocus?`. Single numeric input, `inputMode="numeric"`, `autocomplete="one-time-code"`, auto-submit. |
| `SegmentedControl` | `options: { value; label; icon? }[]`, `value`, `onChange`, `size?` |
| `Tabs` | `items: { id; label; badge?: number }[]`, `value`, `onChange`, `children` (active panel) |

### Feedback
| Primitive | Key props |
|---|---|
| `EmptyState` | `title`, `description?`, `icon?`, `action?: ReactNode` |
| `Toast` / `useToast()` | `toast({ tone?: 'info'\|'positive'\|'warning'\|'critical'; title; description?; duration? })`. Renders server messages as text, never HTML. |
| `ConfettiOnce` | `fire: boolean`, `onDone?`, `colors?: string[]`. Payment success only. Suppressed under reduced motion. |

### Credentials
| Primitive | Key props |
|---|---|
| `QrCard` | `value: string`, `label?`, `caption?`, `size?: number` (176), `expiry?: string`. Never renders a plaintext secret in the DOM before reveal. |
| `BadgeCard` | `name`, `unit`, `role`, `estate`, `status: 'active'\|'expired'\|'pending'\|'revoked'`, `photoUrl?`, `validUntil?`, `seal?`, `liveness?: boolean` (true), `offline?: boolean`, `lastValidAt?: string`. One-shot gold sweep on open plus 6-8s liveness loop; sweep and loop suppressed when `offline` or reduced motion; offline shows amber staleness stamp. |
| `WifiCard` | `ssid`, `password`, `security?: 'WPA'\|'WEP'\|'nopass'` ('WPA'), `hidden?: boolean`, `instructions?: string` (rendered via SanitizedHtml), `expiry?`. Reveal-on-hold password; base QR carries empty `P:` until revealed. |

### Messaging (M14)
| Primitive | Key props |
|---|---|
| `MessageBubble` | `variant: 'sent'\|'received'\|'system'`, `author?`, `time?`, `pending?: boolean`, `children`. NO blur on bubbles. |
| `Composer` | `value`, `onChange`, `onSend`, `placeholder?`, `disabled?`, `slowModeSeconds?`, `canMentionEveryone?: boolean`, `attachmentSlot?`, `mentionSlot?`. Tier-2 glass. |
| `ReactionBar` | `reactions: { emoji; count; reacted }[]`, `onReact: (emoji) => void`, `options?: string[]`. Glow bloom, no overshoot. |
| `UnreadDivider` | `label?` ('New messages'). Jade hairline. |

### Deliveries (M15, Addendum C7)
| Primitive | Key props |
|---|---|
| `DeliveryStatusTracker` | `current: 'expected'\|'arrived'\|'custody'\|'collected'`, `steps?: { status; time?; actor? }[]` (per-step timestamp + actor from the delivery_events trail), `priority?: boolean` (food/perishable amber accent). Tier-1 glass timeline; reached steps advance in with a staggered rise, active step pulses; reduced motion collapses to a fade and stills the pulse. |
| `GateDeliveryCard` | `unit: string` (unit label only, never resident PII), `vendor?`, `courierName?`, `status: DeliveryStatus`, `priority?: boolean` (amber accent bar), `onArrive?`, `onCustody?`, `onHandover?`. Opaque gate surface (no glass), giant type, 64px action targets. Only the provided handlers render as one-tap slots. |

### Rich text
| Primitive | Key props |
|---|---|
| `SanitizedHtml` | `html: string`, `as?: ElementType` ('div'), `className?`. The ONLY legal `dangerouslySetInnerHTML` in the app. Allowlist: `p, br, b, i, strong, em, ul, ol, li, a[href], h3, h4`; strips scripts, handlers, `style`, non-http(s) hrefs; adds `rel="noopener noreferrer"` to links. |

---

## Layouts / Shells (`@/design` re-exports `@/Layouts`)

All shells: dark default, light first-class, keyboard focus visible (gold 2px
offset), responsive to 360px, offline-aware where relevant.

| Shell | Purpose | Key props |
|---|---|---|
| `HQShell` | HQ admin surfaces | `children`, `title?`, `nav?`, `user?` |
| `ConsoleShell` | Estate manager / accountant | `children`, `title?`, `nav?`, `role?: 'manager'\|'accountant'\|'facility'`, `approvalsCount?: number`, `density?`, `gateVariant?: boolean` |
| `GateShell` | Gate station (opaque gate theme) | `children`, `offline?: { lastSynced: string }`, `tiles?` (four-tile home), `title?`. 64px targets. |
| `ResidentShell` | Resident app / web | `children`, `title?`, `nav?`, `home?: boolean` (task-first frame). Exposes A / A+ / A++ control. |
| `StayerShell` | Shortlet stayer (web-first) | `children`, `estateName?`, `title?`. Minimal chrome. |

---

## Pages (`@/Pages/Marketing`)

- `Landing` : the marketing site (problem-first hero, living console fragment, two
  buyer tracks, security/NDPR, waitlist form posting `POST /api/v1/leads`,
  CasaPro Intelligence).
- `Styleguide` : QA visual oracle. Renders every primitive in all states, all
  three glass tiers over the brightest gradient zone, the gate theme, the
  console-density variant, every motion preset with a reduced-motion toggle, and
  the badge liveness loop. Mounted by the orchestrator at `GET /styleguide`.

---

## Reconciliation log
Builders: note any prop deltas you need below and ping design-lead.

- (none yet)
