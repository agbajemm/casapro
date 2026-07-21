import type { ReactNode } from 'react';
import { cn } from '../lib/cn';

type Tone = 'neutral' | 'positive' | 'pending' | 'critical';

export interface TimelineItem {
  id: string;
  title: string;
  time?: string;
  description?: string;
  tone?: Tone;
  icon?: ReactNode;
}

export interface TimelineProps {
  items: TimelineItem[];
  className?: string;
}

const DOT: Record<Tone, string> = {
  neutral: 'bg-cp-gold-soft',
  positive: 'bg-cp-jade',
  pending: 'bg-cp-amber',
  critical: 'bg-cp-coral',
};

/** Vertical event timeline (audit trails, code lifecycle, ticket history). */
export function Timeline({ items, className }: TimelineProps) {
  return (
    <ol className={cn('relative space-y-5 pl-6', className)}>
      <span className="absolute left-[7px] top-1 bottom-1 w-px bg-white/12" aria-hidden="true" />
      {items.map((item) => (
        <li key={item.id} className="relative">
          <span className={cn('absolute -left-[22px] top-1 h-3.5 w-3.5 rounded-full ring-4 ring-black/20', DOT[item.tone ?? 'neutral'])} aria-hidden="true" />
          <div className="flex items-baseline justify-between gap-3">
            <p className="text-sm font-medium text-cp-porcelain">{item.title}</p>
            {item.time && <span className="shrink-0 font-mono text-xs text-cp-porcelain/50">{item.time}</span>}
          </div>
          {item.description && <p className="mt-0.5 text-sm text-cp-porcelain/60">{item.description}</p>}
        </li>
      ))}
    </ol>
  );
}
