import type { ReactNode } from 'react';
import { cn } from '../lib/cn';
import { GlassPanel } from './GlassPanel';
import { ArrowDownIcon, ArrowUpIcon } from './icons';

type Tone = 'neutral' | 'positive' | 'warning' | 'critical';

export interface StatCardProps {
  label: string;
  value: ReactNode;
  delta?: { value: string; direction: 'up' | 'down' | 'flat' };
  icon?: ReactNode;
  hint?: string;
  tone?: Tone;
  loading?: boolean;
  className?: string;
}

const ACCENT: Record<Tone, string> = {
  neutral: 'text-cp-gold-soft',
  positive: 'text-cp-jade',
  warning: 'text-cp-amber',
  critical: 'text-cp-coral',
};

export function StatCard({ label, value, delta, icon, hint, tone = 'neutral', loading = false, className }: StatCardProps) {
  return (
    <GlassPanel tier={1} className={cn('p-4', className)}>
      <div className="flex items-start justify-between gap-3">
        <p className="text-sm text-cp-porcelain/70">{label}</p>
        {icon && <span className={cn('shrink-0', ACCENT[tone])}>{icon}</span>}
      </div>

      {loading ? (
        <div className="cp-skeleton mt-3 h-8 w-28" />
      ) : (
        <div className="mt-2 text-2xl font-semibold text-cp-porcelain">{value}</div>
      )}

      {delta && !loading && (
        // The direction is carried by the arrow shape and its accent tint, never
        // by accent-colored body text: coral and jade both fail AA as text on
        // glass (R1 anti-pattern 4), so the value stays porcelain and legible.
        <div className="mt-2 inline-flex items-center gap-1 text-sm text-cp-porcelain">
          {delta.direction === 'up' && <ArrowUpIcon size={14} className="text-cp-jade" />}
          {delta.direction === 'down' && <ArrowDownIcon size={14} className="text-cp-coral" />}
          <span>{delta.value}</span>
        </div>
      )}

      {hint && !loading && <p className="mt-1 text-xs text-cp-porcelain/70">{hint}</p>}
    </GlassPanel>
  );
}
