import type { ReactNode } from 'react';
import { motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { useAppReducedMotion } from '../lib/useAppReducedMotion';
import { badgeLiveness, badgeSweep } from '../motion/presets';
import { GlassPanel } from './GlassPanel';
import { StatusChip } from './StatusChip';
import { ShieldIcon, UserIcon } from './icons';

type BadgeStatus = 'active' | 'expired' | 'pending' | 'revoked';

export interface BadgeCardProps {
  name: string;
  unit: string;
  role: string;
  estate: string;
  status: BadgeStatus;
  photoUrl?: string;
  validUntil?: string;
  seal?: ReactNode;
  /** Show the liveness shimmer loop while displayed. Default true. */
  liveness?: boolean;
  /** Offline cached badge: suppress liveness, stamp staleness honestly. */
  offline?: boolean;
  lastValidAt?: string;
  className?: string;
}

const STATUS_TONE = {
  active: 'positive',
  expired: 'critical',
  pending: 'pending',
  revoked: 'critical',
} as const;

const STATUS_LABEL: Record<BadgeStatus, string> = {
  active: 'Active',
  expired: 'Expired',
  pending: 'Pending',
  revoked: 'Revoked',
};

/**
 * The membership proof artifact (M3, R3 Section 7). Photo-forward, color-flooded
 * verdict, gold seal. One-shot gold sweep on open plus a slow 6-8s liveness loop
 * that is the anti-screenshot trust cue. Sweep and loop are suppressed under
 * reduced motion and whenever the badge is an offline cache (liveness must never
 * imply freshness it cannot guarantee); offline shows the amber staleness stamp.
 */
export function BadgeCard({
  name,
  unit,
  role,
  estate,
  status,
  photoUrl,
  validUntil,
  seal,
  liveness = true,
  offline = false,
  lastValidAt,
  className,
}: BadgeCardProps) {
  const reduced = useAppReducedMotion();
  const animate = !reduced && !offline;
  const showLiveness = animate && liveness && status === 'active';

  return (
    <GlassPanel tier={3} scrim className={cn('relative w-full max-w-sm p-6', className)}>
      {/* One-shot gold sweep on open across the whole card. */}
      {animate && (
        <motion.div
          variants={badgeSweep}
          initial="initial"
          animate="animate"
          className="pointer-events-none absolute inset-0 z-20 bg-gradient-to-r from-transparent via-white/25 to-transparent"
          aria-hidden="true"
        />
      )}

      <div className="relative z-10 flex flex-col items-center text-center">
        <div className="relative">
          <div className="h-28 w-28 overflow-hidden rounded-2xl border border-white/20 bg-white/10">
            {photoUrl ? (
              <img src={photoUrl} alt={`${name} badge photo`} className="h-full w-full object-cover" />
            ) : (
              <div className="flex h-full w-full items-center justify-center text-cp-porcelain/40">
                <UserIcon size={48} />
              </div>
            )}
          </div>
          {/* Gold seal with the low-amplitude liveness shimmer. */}
          <div className="absolute -bottom-2 -right-2 grid h-10 w-10 place-items-center overflow-hidden rounded-full bg-cp-gold text-cp-ink shadow-lg">
            {seal ?? <ShieldIcon size={18} />}
            {showLiveness && (
              <motion.span
                variants={badgeLiveness}
                animate="animate"
                className="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-white/70 to-transparent"
                aria-hidden="true"
              />
            )}
          </div>
        </div>

        <h3 className="mt-5 font-display text-2xl text-cp-porcelain">{name}</h3>
        <p className="mt-1 text-sm text-cp-porcelain/70">
          {role} · {unit}
        </p>
        <p className="mt-0.5 text-xs uppercase tracking-wider text-cp-gold-soft">{estate}</p>

        <div className="mt-4">
          <StatusChip label={STATUS_LABEL[status]} tone={STATUS_TONE[status]} solid />
        </div>

        {offline && lastValidAt ? (
          <p className="mt-4 rounded-lg bg-cp-amber/15 px-3 py-1.5 text-xs text-cp-amber">Offline. Last valid as of {lastValidAt}</p>
        ) : validUntil ? (
          <p className="mt-4 text-xs text-cp-porcelain/70">Valid until {validUntil}</p>
        ) : null}
      </div>
    </GlassPanel>
  );
}
