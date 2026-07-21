import type { Variants, Transition } from 'framer-motion';
import { duration, easing } from '../tokens/motion';

/**
 * Named Framer Motion presets implementing the R2 Section 9 table verbatim.
 * No spring with bounce > 0 exists here; the four easing tokens are the only
 * curves. Reduced-motion collapse is handled by useMotionPreset and by the app
 * root MotionConfig reducedMotion policy.
 */

type Ease = readonly [number, number, number, number];
const enter = easing.enter as unknown as Ease;
const exit = easing.exit as unknown as Ease;
const standard = easing.standard as unknown as Ease;
const glow = easing.glow as unknown as Ease;

/** Route or page change: fade + 12px rise. */
export const pageTransition: Variants = {
  initial: { opacity: 0, y: 12 },
  animate: { opacity: 1, y: 0, transition: { duration: duration.moderate, ease: enter } },
  exit: { opacity: 0, y: 12, transition: { duration: duration.base, ease: exit } },
};

/** GlassModal: scale 0.96 to 1 + fade. Exit shorter. */
export const modalMotion: Variants = {
  initial: { opacity: 0, scale: 0.96 },
  animate: { opacity: 1, scale: 1, transition: { duration: duration.moderate, ease: enter } },
  exit: { opacity: 0, scale: 0.98, transition: { duration: duration.base, ease: exit } },
};

/** Modal / sheet backdrop scrim: opacity only (never animate blur radius). */
export const scrimMotion: Variants = {
  initial: { opacity: 0 },
  animate: { opacity: 1, transition: { duration: duration.moderate, ease: standard } },
  exit: { opacity: 0, transition: { duration: duration.base, ease: exit } },
};

/** Bottom sheet: rise from the edge. */
export const sheetMotion: Variants = {
  initial: { opacity: 0, y: '100%' },
  animate: { opacity: 1, y: 0, transition: { duration: duration.slow, ease: enter } },
  exit: { opacity: 0, y: '100%', transition: { duration: duration.base, ease: exit } },
};

/** Popover / menu / tooltip: scale from trigger origin + fade. Set transformOrigin at the callsite. */
export const popoverMotion: Variants = {
  initial: { opacity: 0, scale: 0.96 },
  animate: { opacity: 1, scale: 1, transition: { duration: duration.base, ease: enter } },
  exit: { opacity: 0, scale: 0.98, transition: { duration: duration.fast, ease: exit } },
};

/** List container: 30ms stagger, applied to the first children only (cap 8 at callsite). */
export const listContainer: Variants = {
  initial: {},
  animate: { transition: { staggerChildren: 0.03 } },
};

/** List / table item: fade + 10px rise. */
export const listItem: Variants = {
  initial: { opacity: 0, y: 10 },
  animate: { opacity: 1, y: 0, transition: { duration: duration.base, ease: enter } },
};

/** Toast: fade + 8px rise. */
export const toastMotion: Variants = {
  initial: { opacity: 0, y: 8 },
  animate: { opacity: 1, y: 0, transition: { duration: duration.moderate, ease: enter } },
  exit: { opacity: 0, y: 8, transition: { duration: duration.base, ease: exit } },
};

/** Button press: scale to 0.97. Use as whileTap. */
export const buttonPress = { scale: 0.97 };
export const buttonPressTransition: Transition = { duration: duration.instant, ease: standard };

/** Reaction bloom: scale 0.8 to 1 + a glow that fades (glow is a sibling layer). */
export const reactionBloom: Variants = {
  initial: { scale: 0.8, opacity: 0 },
  animate: { scale: 1, opacity: 1, transition: { duration: duration.fast, ease: enter } },
};
export const reactionGlow: Variants = {
  initial: { opacity: 0.6, scale: 0.6 },
  animate: { opacity: 0, scale: 1.6, transition: { duration: 0.3, ease: glow } },
};

/** M14 new incoming message slide-in: fade + 10px rise (180ms). */
export const messageSlideIn: Variants = {
  initial: { opacity: 0, y: 10 },
  animate: { opacity: 1, y: 0, transition: { duration: duration.base, ease: enter } },
};

/** Unread divider: fade only, never slide. */
export const unreadDividerMotion: Variants = {
  initial: { opacity: 0 },
  animate: { opacity: 1, transition: { duration: duration.base, ease: enter } },
};

/** Badge open: one-shot gold specular sweep across the seal (transform + opacity). */
export const badgeSweep: Variants = {
  initial: { x: '-120%', opacity: 0 },
  animate: {
    x: '120%',
    opacity: [0, 0.9, 0],
    transition: { duration: duration.signature, ease: glow },
  },
};

/** Badge liveness: slow low-amplitude shimmer loop, ~6-8s. Ambient band. */
export const badgeLiveness: Variants = {
  animate: {
    x: ['-120%', '120%'],
    opacity: [0, 0.5, 0],
    transition: { duration: 6.5, ease: glow, repeat: Infinity, repeatDelay: 1.5 },
  },
};

/** Gate-code digit stamp: fade + scale 0.8 to 1, 90ms stagger by index. */
export function gateCodeDigit(index: number): Variants {
  return {
    initial: { opacity: 0, scale: 0.8 },
    animate: {
      opacity: 1,
      scale: 1,
      transition: { duration: 0.16, ease: enter, delay: index * 0.09 },
    },
  };
}

/** Public verify ACTIVE pulse: opacity breathe, no scale. */
export const verifyPulse: Variants = {
  animate: {
    opacity: [0.55, 1, 0.55],
    transition: { duration: 2.4, ease: glow, repeat: Infinity },
  },
};

/** The pure opacity-fade collapse used under reduced motion for any preset. */
export const fadeOnly: Variants = {
  initial: { opacity: 0 },
  animate: { opacity: 1, transition: { duration: duration.fast } },
  exit: { opacity: 0, transition: { duration: duration.fast } },
};
