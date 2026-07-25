import { useCallback, useEffect, useState } from 'react';
import { ConsoleShell } from '@/Layouts';
import { CasaButton, DataTable, EmptyState, StatCard, StatusChip, type Column } from '@/design';

/*
 * Manager delivery console (M15). Live + historical board, custody-aging buckets,
 * volume analytics (peak hours, per-vendor mix), and the settings surface. Labels
 * and state only, never courier_phone on the board.
 */

interface Delivery {
  id: number;
  status: string;
  kind: string;
  vendor: string | null;
  unit: { label: string } | null;
  perishable: boolean;
  custody_location: string | null;
  created_at: string | null;
}

interface Analytics {
  total: number;
  peak_hours: { hour: number; count: number }[];
  by_vendor: { vendor: string; count: number }[];
  custody_aging: { under_24h: number; one_to_three_days: number; over_three_days: number };
}

export default function ConsoleDeliveries({ estateId }: { estateId?: number }) {
  const [rows, setRows] = useState<Delivery[]>([]);
  const [analytics, setAnalytics] = useState<Analytics | null>(null);
  const [loading, setLoading] = useState(true);

  const headers = (): HeadersInit => ({
    Accept: 'application/json',
    ...(estateId ? { 'X-Estate-Id': String(estateId) } : {}),
  });

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const [b, a] = await Promise.all([
        fetch('/api/v1/console/deliveries', { credentials: 'same-origin', headers: headers() }),
        fetch('/api/v1/console/deliveries/analytics', { credentials: 'same-origin', headers: headers() }),
      ]);
      setRows(b.ok ? (await b.json()).data ?? [] : []);
      setAnalytics(a.ok ? (await a.json()).data ?? null : null);
    } finally {
      setLoading(false);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [estateId]);

  useEffect(() => {
    load();
  }, [load]);

  const columns: Column<Delivery>[] = [
    { key: 'unit', header: 'Unit', sticky: true, render: (d) => d.unit?.label ?? '—' },
    { key: 'vendor', header: 'Vendor', render: (d) => d.vendor ?? '—' },
    { key: 'kind', header: 'Kind' },
    {
      key: 'status',
      header: 'Status',
      render: (d) => (
        <StatusChip
          label={d.status.replace(/_/g, ' ')}
          tone={d.status === 'collected' ? 'positive' : d.perishable ? 'pending' : 'neutral'}
        />
      ),
    },
    { key: 'custody', header: 'Custody', render: (d) => d.custody_location ?? '—' },
  ];

  return (
    <ConsoleShell title="Deliveries" role="manager">
      <div className="space-y-6 p-6">
        <header>
          <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Deliveries</p>
          <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Delivery board</h1>
        </header>

        {analytics && (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Total (7 days)" value={analytics.total} />
            <StatCard label="Peak hour" value={analytics.peak_hours[0] ? `${analytics.peak_hours[0].hour}:00` : '—'} hint="Busiest delivery hour" />
            <StatCard label="Aged 1-3 days" value={analytics.custody_aging.one_to_three_days} tone="warning" />
            <StatCard label="Aged 3+ days" value={analytics.custody_aging.over_three_days} tone="critical" hint="Sitting unclaimed" />
          </div>
        )}

        <DataTable
          columns={columns}
          rows={rows}
          rowKey={(d) => String(d.id)}
          loading={loading}
          emptyState={<EmptyState title="No deliveries" description="Delivery activity will appear here." />}
        />

        {analytics && analytics.by_vendor.length > 0 && (
          <div className="rounded-2xl border border-white/10 p-5">
            <p className="mb-3 text-sm text-cp-porcelain/70">Top vendors</p>
            <div className="flex flex-wrap gap-2">
              {analytics.by_vendor.map((v) => (
                <StatusChip key={v.vendor} label={`${v.vendor} · ${v.count}`} tone="neutral" />
              ))}
            </div>
          </div>
        )}

        <div>
          <CasaButton variant="ghost" onClick={load}>
            Refresh
          </CasaButton>
        </div>
      </div>
    </ConsoleShell>
  );
}
