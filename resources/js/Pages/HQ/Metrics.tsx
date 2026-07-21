import { HQShell } from '@/Layouts';
import { StatCard, GlassPanel, AmountText } from '@/design';

interface Props {
  metrics?: {
    estates: { total: number; active: number; onboarding: number };
    units: number;
    occupancies: { active: number; closed: number };
  };
  aiUsage?: {
    totals: { input_tokens: number; output_tokens: number; cost_estimate: number };
    cache: { hit_rate: number };
    batch_share: number;
  };
}

/** HQ platform dashboard (core.md 2.1). Renders the AI metering read from B6. */
export default function Metrics({ metrics, aiUsage }: Props) {
  const m = metrics ?? { estates: { total: 0, active: 0, onboarding: 0 }, units: 0, occupancies: { active: 0, closed: 0 } };
  const ai = aiUsage ?? { totals: { input_tokens: 0, output_tokens: 0, cost_estimate: 0 }, cache: { hit_rate: 0 }, batch_share: 0 };

  return (
    <HQShell title="Platform metrics">
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Estates" value={m.estates.total} hint={`${m.estates.active} active`} />
        <StatCard label="Onboarding" value={m.estates.onboarding} tone="warning" />
        <StatCard label="Units" value={m.units} />
        <StatCard label="Active occupancies" value={m.occupancies.active} tone="positive" />
      </div>

      <GlassPanel tier={2} className="mt-6 p-6">
        <h2 className="mb-4 font-display text-lg text-cp-porcelain">CasaPro Intelligence usage</h2>
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <StatCard
            label="Est. spend"
            value={<AmountText kobo={ai.totals.cost_estimate} size="lg" />}
            hint="This period"
          />
          <StatCard label="Cache hit rate" value={`${Math.round(ai.cache.hit_rate * 100)}%`} tone="positive" />
          <StatCard label="Batch share" value={`${Math.round(ai.batch_share * 100)}%`} />
        </div>
      </GlassPanel>
    </HQShell>
  );
}
