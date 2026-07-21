import { useEffect, useRef, useState } from 'react';
import { cn } from '../lib/cn';
import { formatKobo } from '../lib/formatMoney';
import { useAppReducedMotion } from '../lib/useAppReducedMotion';

type Size = 'sm' | 'md' | 'lg' | 'display';
type Tone = 'default' | 'positive' | 'negative';

export interface AmountTextProps {
  /** Integer kobo (CLAUDE.md money rule). */
  kobo: number;
  currency?: 'NGN' | 'USD';
  /** kobo per 1 USD, required when currency is USD (rate-stamped). */
  rate?: number;
  size?: Size;
  tone?: Tone;
  signed?: boolean;
  /** Count-up on a real value change (600-720ms). Money values only. */
  ticker?: boolean;
  className?: string;
}

const SIZE: Record<Size, string> = {
  sm: 'text-sm',
  md: 'text-base',
  lg: 'text-2xl',
  display: 'font-display text-4xl',
};

// Tone never uses jade/coral as text on glass at body size: positive/negative
// tint applies only at lg/display where the size clears the accent-text bar, and
// otherwise renders porcelain. This keeps the accent-text policy inexpressible to misuse.
const TONE: Record<Tone, string> = {
  default: 'text-cp-porcelain',
  positive: 'text-cp-jade',
  negative: 'text-cp-porcelain',
};

export function AmountText({
  kobo,
  currency = 'NGN',
  rate,
  size = 'md',
  tone = 'default',
  signed = false,
  ticker = false,
  className,
}: AmountTextProps) {
  const reduced = useAppReducedMotion();
  const [display, setDisplay] = useState(kobo);
  const prev = useRef(kobo);

  useEffect(() => {
    if (!ticker || reduced) {
      setDisplay(kobo);
      prev.current = kobo;
      return;
    }
    const from = prev.current;
    const to = kobo;
    if (from === to) return;
    const durationMs = 680;
    const start = performance.now();
    let raf = 0;
    const step = (now: number) => {
      const t = Math.min(1, (now - start) / durationMs);
      const eased = 1 - Math.pow(1 - t, 3);
      setDisplay(Math.round(from + (to - from) * eased));
      if (t < 1) {
        raf = requestAnimationFrame(step);
      } else {
        prev.current = to;
      }
    };
    raf = requestAnimationFrame(step);
    return () => cancelAnimationFrame(raf);
  }, [kobo, ticker, reduced]);

  const tinted = tone === 'positive' && (size === 'lg' || size === 'display') ? 'text-cp-jade' : TONE[tone];

  return (
    <span
      className={cn('font-mono tabular-nums tracking-tight', SIZE[size], tinted, className)}
      aria-label={formatKobo(kobo, { currency, rate, signed })}
    >
      {formatKobo(display, { currency, rate, signed })}
    </span>
  );
}
