/**
 * CasaPro OS color tokens: "Casa Verde and First Light" (PLAYBOOK Section 1).
 * These mirror the CSS custom properties in resources/css/app.css. Feature code
 * uses Tailwind cp-* utilities; this map exists for the rare case JS needs a hex
 * (canvas, confetti particles, QR foreground). No raw hex in feature code.
 */
export const colors = {
  abyss: '#071e17',
  canopy: '#0a2e23',
  canopy2: '#12463a',
  gold: '#c9a961',
  goldSoft: '#e3cfa2',
  jade: '#2fbf8f',
  porcelain: '#f6f3ec',
  ink: '#10161a',
  amber: '#e0a458',
  coral: '#d96c5f',
} as const;

export type ColorToken = keyof typeof colors;

/**
 * Accent-text policy (SYNTHESIS 1.3, R1 Section 2), encoded so misuse is
 * impossible. Over the glass gradient only porcelain and gold-soft clear AA body.
 * Gold, jade, amber are accent-only (fills, 20px+ bold, scrimmed). Coral is never
 * text on glass.
 */
export const textOnGlass = {
  /** Primary body text on any glass tier. Passes AA and AAA everywhere. */
  primary: 'text-cp-porcelain',
  /** Secondary text on glass. Passes AA body everywhere. */
  secondary: 'text-cp-gold-soft',
} as const;

/** Solid (non-glass) surfaces: the full palette is legible, used by the gate theme. */
export const textOnSolid = {
  primary: 'text-cp-porcelain',
  onGold: 'text-cp-ink',
  onJade: 'text-cp-ink',
  onAmber: 'text-cp-ink',
  onCoral: 'text-cp-porcelain',
} as const;
