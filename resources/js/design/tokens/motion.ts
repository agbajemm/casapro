/**
 * Motion tokens (R2 Section 2, SYNTHESIS 2.3). No feature writes a raw duration or
 * curve. No curve overshoots: the bezier set deliberately contains no bounce.
 */
export const duration = {
  instant: 0.08,
  fast: 0.12,
  base: 0.18,
  moderate: 0.24,
  slow: 0.32,
  /** Reserved band: spent at most once per flow. */
  signature: 0.6,
  /** Background drift only, suppressed under reduced motion. */
  ambient: 12,
} as const;

/** Cubic-bezier control points, identical to the Flutter Cubic constants. */
export const easing = {
  enter: [0.05, 0.7, 0.1, 1.0],
  exit: [0.3, 0.0, 0.8, 0.15],
  standard: [0.2, 0.0, 0.0, 1.0],
  glow: [0.4, 0.0, 0.2, 1.0],
} as const;

export type DurationToken = keyof typeof duration;
export type EasingToken = keyof typeof easing;

export const motion = { duration, easing } as const;
