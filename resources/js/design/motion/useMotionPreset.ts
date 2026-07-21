import type { Variants } from 'framer-motion';
import { useAppReducedMotion } from '../lib/useAppReducedMotion';
import { fadeOnly } from './presets';

/**
 * Returns the given preset, or its reduced-motion collapse (a pure opacity fade)
 * when the OS or the in-app setting prefers reduced motion. Framer's app-root
 * MotionConfig already strips transforms under reduced motion; this hook is for
 * the bespoke cases where we want an explicit fade variant (confetti, tickers,
 * shimmer, gate-code) rather than relying on the blanket policy.
 */
export function useMotionPreset(preset: Variants): Variants {
  const reduced = useAppReducedMotion();
  return reduced ? fadeOnly : preset;
}
