import { useEffect, useState } from 'react';
import { HQShell } from '@/Layouts';
import { StatCard, GlassPanel, DataTable, StatusChip, EmptyState, type Column } from '@/design';

interface Summary {
  window: string;
  sent: number;
  delivered_estimate: number;
  pruned_tokens: number;
  by_category: Record<string, number>;
}

interface Delivery {
  id: number;
  estate_id: number | null;
  user_id: number;
  device_id: number | null;
  category: string;
  status: string;
  collapse_key: string | null;
  title: string | null;
  route: string | null;
  provider_error: string | null;
  created_at: string | null;
}

interface Props {
  summary?: Summary;
  deliveries?: Delivery[];
}

type Tone = 'positive' | 'pending' | 'critical' | 'neutral' | 'info';

const STATUS_TONE: Record<string, Tone> = {
  sent: 'info',
  delivered: 'positive',
  held: 'pending',
  coalesced: 'pending',
  summary: 'neutral',
  pruned: 'critical',
  failed: 'critical',
  skipped: 'neutral',
};

async function getJson<T>(url: string): Promise<T | null> {
  try {
    const res = await fetch(url, {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    if (!res.ok) return null;
    const body = (await res.json()) as { data: T };
    return body.data;
  } catch {
    return null;
  }
}

/**
 * HQ push deliverability panel (push.md Section 2). Reads the hq_admin-only
 * observability endpoints: sent, a delivered-ish estimate, pruned tokens, and the
 * recent push_deliveries log with per-status verdict chips. Server props are used
 * when present; otherwise the page fetches the API on mount so it works whether or
 * not the HQ shell hydrates it with data.
 */
export default function Deliverability({ summary: initialSummary, deliveries: initialDeliveries }: Props) {
  const [summary, setSummary] = useState<Summary | null>(initialSummary ?? null);
  const [deliveries, setDeliveries] = useState<Delivery[] | null>(initialDeliveries ?? null);
  const [loading, setLoading] = useState(!initialSummary || !initialDeliveries);

  useEffect(() => {
    if (initialSummary && initialDeliveries) return;
    let active = true;
    void Promise.all([
      getJson<Summary>('/api/v1/hq/push/summary'),
      getJson<Delivery[]>('/api/v1/hq/push/deliveries'),
    ]).then(([s, d]) => {
      if (!active) return;
      if (s) setSummary(s);
      if (d) setDeliveries(d);
      setLoading(false);
    });
    return () => {
      active = false;
    };
  }, [initialSummary, initialDeliveries]);

  const columns: Column<Delivery>[] = [
    { key: 'created_at', header: 'When', render: (r) => (r.created_at ? new Date(r.created_at).toLocaleString() : '-') },
    { key: 'category', header: 'Category', sticky: true, render: (r) => r.category },
    {
      key: 'status',
      header: 'Status',
      render: (r) => <StatusChip label={r.status} tone={STATUS_TONE[r.status] ?? 'neutral'} size="sm" />,
    },
    { key: 'title', header: 'Title', render: (r) => r.title ?? <span className="text-cp-porcelain/40">redacted</span> },
    { key: 'collapse_key', header: 'Collapse key', render: (r) => r.collapse_key ?? '-' },
    { key: 'provider_error', header: 'Error', align: 'right', render: (r) => r.provider_error ?? '-' },
  ];

  const categories = summary ? Object.entries(summary.by_category) : [];

  return (
    <HQShell title="Push deliverability">
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Sent" value={summary?.sent ?? 0} hint={summary?.window} loading={loading} />
        <StatCard label="Delivered (est.)" value={summary?.delivered_estimate ?? 0} tone="positive" loading={loading} />
        <StatCard label="Pruned tokens" value={summary?.pruned_tokens ?? 0} tone="warning" loading={loading} />
        <StatCard label="Categories active" value={categories.length} loading={loading} />
      </div>

      {categories.length > 0 && (
        <GlassPanel tier={2} className="mt-6 p-6">
          <h2 className="mb-4 font-display text-lg text-cp-porcelain">Sent by category</h2>
          <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            {categories.map(([category, total]) => (
              <StatCard key={category} label={category} value={total} />
            ))}
          </div>
        </GlassPanel>
      )}

      <GlassPanel tier={2} className="mt-6 p-2 sm:p-4">
        <h2 className="mb-4 px-2 font-display text-lg text-cp-porcelain">Recent deliveries</h2>
        <DataTable
          columns={columns}
          rows={deliveries ?? []}
          rowKey={(r) => String(r.id)}
          loading={loading}
          emptyState={
            <EmptyState
              title="No deliveries yet"
              description="Push deliveries will appear here as notifications go out across estates."
            />
          }
        />
      </GlassPanel>
    </HQShell>
  );
}
