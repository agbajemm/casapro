import { forwardRef, type ElementType, type HTMLAttributes, type ReactNode } from 'react';
import { cn } from '../lib/cn';
import type { GlassTier } from '../tokens/glass';

export interface GlassPanelProps extends HTMLAttributes<HTMLElement> {
  /** Elevation tier. 1 inline, 2 floating, 3 modal. Default 1. */
  tier?: GlassTier;
  /** Render element. Default div. */
  as?: ElementType;
  /**
   * Auto text scrim under content to hold AA over a bright glow (R1 Decision 4).
   * 'auto' (default) enables it on tiers 2 and 3, which is where a panel can float
   * over a glow. Pass true/false to force.
   */
  scrim?: boolean | 'auto';
  /** Nested glass: drop blur, become a flat translucent fill (R1 ban 1). */
  inset?: boolean;
  /** Subtle hover lift for clickable panels. */
  interactive?: boolean;
  children?: ReactNode;
}

/**
 * The base glass surface. Encodes the three-tier system, the reduce-transparency
 * solid swap (via CSS), and the auto text scrim. Never nests blur: pass `inset`
 * for a glass surface that sits on another glass surface.
 */
export const GlassPanel = forwardRef<HTMLElement, GlassPanelProps>(function GlassPanel(
  { tier = 1, as, scrim = 'auto', inset = false, interactive = false, className, children, ...rest },
  ref,
) {
  const Component = (as ?? 'div') as ElementType;
  const showScrim = scrim === 'auto' ? tier >= 2 : scrim;
  const tierClass = inset ? 'cp-glass-inset' : tier === 3 ? 'cp-glass-3' : tier === 2 ? 'cp-glass-2' : 'cp-glass-1';

  return (
    <Component
      ref={ref}
      className={cn(
        tierClass,
        'overflow-hidden',
        interactive && 'transition-transform duration-150 hover:-translate-y-0.5',
        className,
      )}
      {...rest}
    >
      {showScrim && <div className="cp-scrim" aria-hidden="true" />}
      <div className="relative">{children}</div>
    </Component>
  );
});
