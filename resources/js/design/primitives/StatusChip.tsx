import type { ReactNode } from 'react';
import { cn } from '../lib/cn';
import { AlertIcon, CheckIcon, ClockIcon, InfoIcon } from './icons';

type Tone = 'positive' | 'pending' | 'critical' | 'neutral' | 'info';

export interface StatusChipProps {
  label: string;
  tone: Tone;
  icon?: ReactNode;
  /** Solid filled chip (used on the gate and for critical states) vs outline. */
  solid?: boolean;
  size?: 'sm' | 'md';
  className?: string;
}

/**
 * Verdict chip. Never color alone: always color + icon + word (SYNTHESIS 2.5).
 * Coral is never text on glass here: the critical outline uses porcelain text with
 * a coral icon and coral border; the solid critical chip uses porcelain on solid
 * coral. So misuse of coral-as-body-text-on-glass is not expressible.
 */
const DEFAULT_ICON: Record<Tone, ReactNode> = {
  positive: <CheckIcon size={16} />,
  pending: <ClockIcon size={16} />,
  critical: <AlertIcon size={16} />,
  neutral: <InfoIcon size={16} />,
  info: <InfoIcon size={16} />,
};

const OUTLINE: Record<Tone, string> = {
  positive: 'border-cp-jade/50 text-cp-porcelain [&_svg]:text-cp-jade',
  pending: 'border-cp-amber/50 text-cp-porcelain [&_svg]:text-cp-amber',
  critical: 'border-cp-coral/60 text-cp-porcelain [&_svg]:text-cp-coral',
  neutral: 'border-white/20 text-cp-porcelain/90 [&_svg]:text-cp-porcelain/70',
  info: 'border-cp-gold/40 text-cp-porcelain [&_svg]:text-cp-gold',
};

const SOLID: Record<Tone, string> = {
  positive: 'bg-cp-jade text-cp-ink',
  pending: 'bg-cp-amber text-cp-ink',
  // Ink on solid coral clears AA body (5.44:1); porcelain (3.03:1) fails body.
  critical: 'bg-cp-coral text-cp-ink',
  neutral: 'bg-white/15 text-cp-porcelain',
  info: 'bg-cp-gold text-cp-ink',
};

export function StatusChip({ label, tone, icon, solid = false, size = 'md', className }: StatusChipProps) {
  return (
    <span
      className={cn(
        'inline-flex items-center gap-1.5 rounded-full font-medium',
        size === 'sm' ? 'px-2 py-0.5 text-xs' : 'px-3 py-1 text-sm',
        solid ? SOLID[tone] : cn('border bg-transparent', OUTLINE[tone]),
        className,
      )}
    >
      {icon ?? DEFAULT_ICON[tone]}
      <span>{label}</span>
    </span>
  );
}
