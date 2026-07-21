import { cn } from '../lib/cn';
import { CasaButton } from './CasaButton';
import type { DeliveryStatus } from './DeliveryStatusTracker';
import { CarIcon, CheckIcon, KeyIcon } from './icons';

export interface GateDeliveryCardProps {
  /** Unit label only. The guard never sees resident personal data (C3 non-enumeration). */
  unit: string;
  vendor?: string;
  courierName?: string;
  status: DeliveryStatus;
  /** Food / perishable: amber accent, prioritized so it is never left to spoil (C3/C4). */
  priority?: boolean;
  onArrive?: () => void;
  onCustody?: () => void;
  onHandover?: () => void;
  className?: string;
}

const STATUS_WORD: Record<DeliveryStatus, string> = {
  expected: 'Expected',
  arrived: 'At gate',
  custody: 'In custody',
  collected: 'Collected',
};

/**
 * Gate station delivery card (Addendum C7). Opaque gate surface, no glass, no
 * gradient (R1 Section 7 gate rules): solid fill, giant type, 64px action targets
 * with generous spacing for a gloved, hurried thumb. Food/priority carries the
 * amber accent bar. One-tap action slots (arrive / custody / handover) surface only
 * the handlers the caller provides for the current state.
 */
export function GateDeliveryCard({
  unit,
  vendor,
  courierName,
  status,
  priority = false,
  onArrive,
  onCustody,
  onHandover,
  className,
}: GateDeliveryCardProps) {
  return (
    <div className={cn('cp-gate-surface overflow-hidden', priority && 'border-l-4 border-l-cp-amber', className)}>
      {priority && (
        <div className="bg-cp-amber px-5 py-2 text-lg font-bold uppercase tracking-wide text-cp-ink">Priority: food</div>
      )}

      <div className="p-6">
        <div className="flex items-start justify-between gap-4">
          <div className="min-w-0">
            <p className="text-lg font-semibold text-cp-porcelain/70">Delivery for</p>
            <p className="font-display text-5xl font-bold text-cp-porcelain">{unit}</p>
          </div>
          <span className="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-cp-canopy text-cp-gold">
            <CarIcon size={32} />
          </span>
        </div>

        <div className="mt-4 space-y-1 text-xl text-cp-porcelain">
          {vendor && <p><span className="text-cp-porcelain/60">Vendor:</span> {vendor}</p>}
          {courierName && <p><span className="text-cp-porcelain/60">Courier:</span> {courierName}</p>}
          <p className="text-cp-porcelain/70">Status: {STATUS_WORD[status]}</p>
        </div>

        {(onArrive || onCustody || onHandover) && (
          <div className="mt-6 grid gap-3 sm:grid-cols-2">
            {onArrive && (
              <CasaButton size="gate" fullWidth icon={<KeyIcon size={26} />} onClick={onArrive}>
                Log arrival
              </CasaButton>
            )}
            {onCustody && (
              <CasaButton size="gate" variant="ghost" fullWidth icon={<CarIcon size={26} />} onClick={onCustody}>
                Take custody
              </CasaButton>
            )}
            {onHandover && (
              <CasaButton size="gate" variant="positive" fullWidth icon={<CheckIcon size={26} />} onClick={onHandover}>
                Hand over
              </CasaButton>
            )}
          </div>
        )}
      </div>
    </div>
  );
}
