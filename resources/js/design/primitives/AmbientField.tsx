import { cn } from '../lib/cn';

export interface AmbientFieldProps {
  /** 2-3% grain over the gradient to kill banding on cheap panels. Default true. */
  grain?: boolean;
  className?: string;
}

/**
 * The painted-once emerald field (R1 Section 4): abyss to canopy-2 with a canopy
 * midpoint, two slow-drifting radial glows (jade upper-left, gold lower-right),
 * optional grain. Fixed layer, transform/opacity only. Drift pauses under reduced
 * motion (handled in CSS). Not rendered under the gate theme (CSS neutralizes it).
 */
export function AmbientField({ grain = true, className }: AmbientFieldProps) {
  return (
    <div className={cn('cp-ambient pointer-events-none fixed inset-0 -z-10', className)} aria-hidden="true">
      <div className="cp-ambient-glow" />
      {grain && <div className="cp-grain" />}
    </div>
  );
}
