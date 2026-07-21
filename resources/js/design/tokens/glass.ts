/**
 * Glass tier tokens (R1 Section 3, SYNTHESIS 2.2). Blur capped at 24px. Elevation
 * is bought with fill, border, and shadow, not more blur. These values back the
 * .cp-glass-1/2/3 CSS classes; exported here for Flutter parity reference and
 * for any JS that needs the numeric budget.
 */
export const glass = {
  tier1: {
    fill: 'rgba(255,255,255,0.08)',
    blur: 12,
    radius: 16,
    shadow: '0 2px 12px rgba(0,0,0,0.25)',
    flutterSigma: 6,
  },
  tier2: {
    fill: 'rgba(255,255,255,0.10)',
    blur: 20,
    radius: 20,
    shadow: '0 8px 32px rgba(0,0,0,0.35)',
    flutterSigma: 10,
  },
  tier3: {
    fill: 'rgba(255,255,255,0.14)',
    blur: 24,
    radius: 24,
    shadow: '0 16px 48px rgba(0,0,0,0.45)',
    flutterSigma: 12,
  },
} as const;

/** On-screen live-blur budget (R1 Section 5): 1 tier-3, 3 tier-2, tier-1 flattens beyond 6. */
export const blurBudget = {
  maxTier3: 1,
  maxTier2: 3,
  tier1FlattenAfter: 6,
  ceilingPx: 24,
} as const;

export type GlassTier = 1 | 2 | 3;
