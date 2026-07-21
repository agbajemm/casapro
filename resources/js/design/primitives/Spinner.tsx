import { cn } from '../lib/cn';

export interface SpinnerProps {
  size?: number;
  className?: string;
  label?: string;
}

/**
 * Inline jade spinner for short, bounded actions only (pay, login, generate,
 * reveal). Never a full-page spinner on a data screen (R2 ban 3). Under reduced
 * motion the global CSS stills the spin; the ring stays as a static indicator.
 */
export function Spinner({ size = 20, className, label = 'Working' }: SpinnerProps) {
  return (
    <span
      role="status"
      aria-label={label}
      className={cn('inline-block animate-spin rounded-full border-2 border-cp-jade/30 border-t-cp-jade', className)}
      style={{ width: size, height: size }}
    />
  );
}
