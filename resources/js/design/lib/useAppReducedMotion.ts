import { useReducedMotion } from 'framer-motion';
import { useTheme } from '../theme/DesignProvider';

/**
 * Single source of truth for "should motion collapse to a fade". True when the OS
 * prefers reduced motion OR the in-app Reduce motion setting is on (R2 Decision 8).
 */
export function useAppReducedMotion(): boolean {
  const osReduced = useReducedMotion();
  const { reduceMotion } = useTheme();
  return Boolean(osReduced) || reduceMotion;
}
