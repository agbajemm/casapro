import { forwardRef, type ButtonHTMLAttributes, type ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { buttonPress, buttonPressTransition } from '../motion/presets';
import { Spinner } from './Spinner';

type Variant = 'primary' | 'positive' | 'destructive' | 'ghost';
type Size = 'sm' | 'md' | 'lg' | 'gate';

export interface CasaButtonProps extends Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'ref'> {
  variant?: Variant;
  size?: Size;
  loading?: boolean;
  icon?: ReactNode;
  iconRight?: ReactNode;
  fullWidth?: boolean;
  /** Render an Inertia Link instead of a button. */
  href?: string;
  children?: ReactNode;
}

const VARIANT: Record<Variant, string> = {
  // Gold primary carries ink labels (contrast 8.10) and a sheen sweep on hover.
  primary: 'cp-btn-primary bg-cp-gold text-cp-ink hover:brightness-105',
  positive: 'bg-cp-jade text-cp-ink hover:brightness-105',
  // Ink label on solid coral clears AA body (5.44:1); porcelain (3.03:1) does not.
  destructive: 'bg-cp-coral text-cp-ink hover:brightness-105',
  ghost: 'cp-glass-1 text-cp-porcelain hover:bg-white/5',
};

const SIZE: Record<Size, string> = {
  sm: 'h-9 px-3 text-sm gap-1.5 rounded-lg',
  md: 'h-11 px-5 text-base gap-2 rounded-xl',
  lg: 'h-13 px-6 text-lg gap-2 rounded-xl',
  // Gate station: 64px targets, weight 700, giant type (R3 Section 2).
  gate: 'min-h-16 px-6 text-xl font-bold gap-3 rounded-2xl',
};

/**
 * The one button. Gold primary (sheen + press 0.97), jade positive, coral
 * destructive, glass ghost. Disabled and loading states never lose the label to a
 * naked spinner. Focus ring is the global gold 2px.
 */
export const CasaButton = forwardRef<HTMLButtonElement, CasaButtonProps>(function CasaButton(
  { variant = 'primary', size = 'md', loading = false, icon, iconRight, fullWidth, href, className, children, disabled, type = 'button', ...rest },
  ref,
) {
  const classes = cn(
    'relative inline-flex select-none items-center justify-center overflow-hidden font-semibold transition-[filter,background-color] duration-150 disabled:cursor-not-allowed disabled:opacity-50',
    VARIANT[variant],
    SIZE[size],
    fullWidth && 'w-full',
    className,
  );

  const content = (
    <>
      {loading ? <Spinner size={size === 'gate' ? 24 : 18} /> : icon}
      {children != null && <span>{children}</span>}
      {!loading && iconRight}
    </>
  );

  if (href) {
    // In-page anchors (#id) and external/protocol links must NOT be Inertia
    // visits: an Inertia Link to a bare hash triggers a server round-trip that
    // remounts the page and destroys sibling component state (WEB-Q2-001, where
    // the waitlist success state was wiped by the hero CTA's #waitlist visit).
    const isPlainAnchor = /^(#|https?:\/\/|mailto:|tel:)/.test(href);
    if (isPlainAnchor) {
      return (
        <a href={href} className={classes}>
          {content}
        </a>
      );
    }
    return (
      <Link href={href} className={classes}>
        {content}
      </Link>
    );
  }

  return (
    <motion.button
      ref={ref}
      type={type}
      className={classes}
      disabled={disabled || loading}
      aria-busy={loading || undefined}
      whileTap={disabled || loading ? undefined : buttonPress}
      transition={buttonPressTransition}
      {...(rest as object)}
    >
      {content}
    </motion.button>
  );
});
