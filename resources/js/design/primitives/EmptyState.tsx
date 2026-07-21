import type { ReactNode } from 'react';
import { cn } from '../lib/cn';

export interface EmptyStateProps {
  title: string;
  description?: string;
  icon?: ReactNode;
  action?: ReactNode;
  className?: string;
}

/**
 * Empty and zero states. Renders server-provided strings as text only, never as
 * HTML (b7 checklist 17).
 */
export function EmptyState({ title, description, icon, action, className }: EmptyStateProps) {
  return (
    <div className={cn('flex flex-col items-center justify-center px-6 py-12 text-center', className)}>
      {icon && <div className="mb-4 text-cp-gold-soft/70">{icon}</div>}
      <h3 className="font-display text-xl text-cp-porcelain">{title}</h3>
      {description && <p className="mt-2 max-w-sm text-sm text-cp-porcelain/60">{description}</p>}
      {action && <div className="mt-6">{action}</div>}
    </div>
  );
}
