/** 4px-base spacing scale. Feature code uses Tailwind spacing utilities; this is the reference. */
export const spacing = {
  px: 1,
  0.5: 2,
  1: 4,
  1.5: 6,
  2: 8,
  3: 12,
  4: 16,
  5: 20,
  6: 24,
  8: 32,
  10: 40,
  12: 48,
  16: 64,
} as const;

/** Minimum touch targets: 44px app floor, 64px gate station (R3 Section 2). */
export const touchTarget = {
  app: 44,
  gate: 64,
} as const;
