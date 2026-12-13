import { HQShell } from '@/Layouts';
import { StatCard } from '@/design';

interface Props {
  metrics?: {
    estates: { total: number; active: number; onboarding: number };
    units: number;
    occupancies: { active: number; closed: number };
  };
}

/** HQ platform dashboard (core.md 2.1). */
export default function Metrics({ metrics }: Props) {
  const m = metrics ?? { estates: { total: 0, active: 0, onboarding: 0 }, units: 0, occupancies: { active: 0, closed: 0 } };

  return (
    <HQShell title="Platform metrics">
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Estates" value={m.estates.total} hint={`${m.estates.active} active`} />
        <StatCard label="Onboarding" value={m.estates.onboarding} tone="warning" />
        <StatCard label="Units" value={m.units} />
        <StatCard label="Active occupancies" value={m.occupancies.active} tone="positive" />
      </div>
    </HQShell>
  );
}
