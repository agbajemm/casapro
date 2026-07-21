import type { ReactNode } from 'react';
import { cn } from '../lib/cn';

export interface TabsProps {
  items: { id: string; label: string; badge?: number }[];
  value: string;
  onChange: (id: string) => void;
  children?: ReactNode;
  className?: string;
}

/** Underline tabs with an optional count badge (used for Approvals inbox counts). */
export function Tabs({ items, value, onChange, children, className }: TabsProps) {
  return (
    <div className={className}>
      <div role="tablist" className="flex gap-1 border-b border-white/10">
        {items.map((item) => {
          const active = item.id === value;
          return (
            <button
              key={item.id}
              role="tab"
              aria-selected={active}
              onClick={() => onChange(item.id)}
              className={cn(
                'relative inline-flex items-center gap-2 px-3 py-2.5 text-sm transition-colors',
                active ? 'text-cp-porcelain' : 'text-cp-porcelain/55 hover:text-cp-porcelain/80',
              )}
            >
              {item.label}
              {item.badge != null && item.badge > 0 && (
                <span className="inline-flex min-w-5 items-center justify-center rounded-full bg-cp-gold px-1.5 text-xs font-semibold text-cp-ink">
                  {item.badge}
                </span>
              )}
              {active && <span className="absolute inset-x-0 -bottom-px h-0.5 rounded-full bg-cp-gold" />}
            </button>
          );
        })}
      </div>
      {children && <div className="pt-4">{children}</div>}
    </div>
  );
}
