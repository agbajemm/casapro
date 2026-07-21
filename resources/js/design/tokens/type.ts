/**
 * Type tokens (SYNTHESIS 2.1). Fraunces display, Switzer body/UI, Spline Sans Mono
 * for codes and money. Resident body is 18px comfortable, 16px floor, scaled by the
 * A / A+ / A++ control via the data-text-scale attribute (see resources/css).
 */
export const fontFamily = {
  display: "'Fraunces', ui-serif, Georgia, serif",
  sans: "'Switzer', 'General Sans', ui-sans-serif, system-ui, sans-serif",
  mono: "'Spline Sans Mono', 'JetBrains Mono', ui-monospace, monospace",
} as const;

/** Resident-comfortable scale in px. Never below 16 (body floor). */
export const typeScale = {
  caption: 13,
  small: 15,
  body: 18,
  bodyStrong: 18,
  subhead: 21,
  title: 26,
  headline: 34,
  display: 46,
} as const;

/** Gate station scale in px (R1 Section 7): giant, weight 700+. */
export const gateTypeScale = {
  body: 20,
  code: 34,
  name: 32,
  verdict: 56,
} as const;

export const textScaleFactor = {
  A: 1,
  'A+': 1.125,
  'A++': 1.25,
} as const;

export type TextScale = keyof typeof textScaleFactor;
