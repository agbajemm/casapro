import { motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { useAppReducedMotion } from '../lib/useAppReducedMotion';
import { listContainer, listItem, verifyPulse } from '../motion/presets';
import { GlassPanel } from './GlassPanel';
import { CheckIcon } from './icons';

export type DeliveryStatus = 'expected' | 'arrived' | 'custody' | 'collected';

export interface DeliveryStep {
  status: DeliveryStatus;
  time?: string;
  /** The guard or resident who handled this step (delivery_events actor). */
  actor?: string;
}

export interface DeliveryStatusTrackerProps {
  /** The furthest lifecycle step reached. */
  current: DeliveryStatus;
  /** Optional per-step timestamp and actor, keyed by status. */
  steps?: DeliveryStep[];
  /** Food / perishable priority: amber accent, prioritized (C4). */
  priority?: boolean;
  className?: string;
}

const ORDER: DeliveryStatus[] = ['expected', 'arrived', 'custody', 'collected'];
const LABEL: Record<DeliveryStatus, string> = {
  expected: 'Expected',
  arrived: 'Arrived at gate',
  custody: 'In custody',
  collected: 'Collected',
};

/**
 * M15 delivery lifecycle timeline (Addendum C7): expected -> arrived -> custody ->
 * collected, as tier-1 glass. Reached steps advance in with a staggered rise and
 * the active step carries a jade (or amber, when priority) pulse. Reduced motion
 * collapses the advance to a fade and stills the pulse. Timestamps and the actor
 * per step come from the immutable delivery_events trail.
 */
export function DeliveryStatusTracker({ current, steps, priority = false, className }: DeliveryStatusTrackerProps) {
  const reduced = useAppReducedMotion();
  const currentIndex = ORDER.indexOf(current);
  const byStatus = new Map((steps ?? []).map((s) => [s.status, s]));
  // Explicit classes (no interpolation) so Tailwind's scanner always emits them.
  const dotDone = priority ? 'bg-cp-amber text-cp-ink' : 'bg-cp-jade text-cp-ink';
  const dotActive = priority ? 'bg-cp-amber' : 'bg-cp-jade';

  return (
    <GlassPanel tier={1} className={cn('p-5', className)}>
      <div className="mb-4 flex items-center justify-between">
        <h3 className="font-display text-lg text-cp-porcelain">Delivery status</h3>
        {priority && (
          <span className="inline-flex items-center gap-1.5 rounded-full bg-cp-amber px-2.5 py-1 text-xs font-semibold text-cp-ink">
            Priority: food
          </span>
        )}
      </div>

      <motion.ol variants={listContainer} initial="initial" animate="animate" className="relative space-y-5 pl-7">
        <span className="absolute left-[10px] top-2 bottom-2 w-px bg-white/12" aria-hidden="true" />
        {ORDER.map((status, i) => {
          const done = i < currentIndex;
          const active = i === currentIndex;
          const event = byStatus.get(status);
          return (
            <motion.li key={status} variants={listItem} className="relative">
              <span
                className={cn(
                  'absolute -left-7 top-0.5 grid h-5 w-5 place-items-center rounded-full ring-4 ring-black/20',
                  done && dotDone,
                  active && dotActive,
                  !done && !active && 'bg-white/15',
                )}
                aria-hidden="true"
              >
                {done && <CheckIcon size={12} />}
                {active && !reduced && (
                  <motion.span variants={verifyPulse} animate="animate" className={cn('absolute inset-0 rounded-full', dotActive)} />
                )}
              </span>
              <div className="flex items-baseline justify-between gap-3">
                <p className={cn('text-sm font-medium', done || active ? 'text-cp-porcelain' : 'text-cp-porcelain/70')}>{LABEL[status]}</p>
                {event?.time && <span className="shrink-0 font-mono text-xs text-cp-porcelain/70">{event.time}</span>}
              </div>
              {event?.actor && <p className="mt-0.5 text-xs text-cp-porcelain/70">by {event.actor}</p>}
            </motion.li>
          );
        })}
      </motion.ol>
    </GlassPanel>
  );
}
