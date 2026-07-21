import { HQShell } from '@/Layouts';
import { DataTable, StatusChip, CasaButton, EmptyState, type Column } from '@/design';

interface EstateRow {
  id: number;
  name: string;
  slug: string;
  type: string;
  status: string;
  plan_id: number | null;
}

interface Props {
  estates?: EstateRow[];
}

const STATUS_TONE: Record<string, 'positive' | 'pending' | 'neutral' | 'critical'> = {
  active: 'positive',
  onboarding: 'pending',
  suspended: 'critical',
  archived: 'neutral',
};

/** HQ estates directory (core.md 2.1). Read via withoutEstateScope on the server. */
export default function EstatesIndex({ estates = [] }: Props) {
  const columns: Column<EstateRow>[] = [
    { key: 'name', header: 'Estate', sticky: true, render: (r) => <span className="text-cp-porcelain">{r.name}</span> },
    { key: 'slug', header: 'Slug', render: (r) => <span className="text-cp-gold-soft">{r.slug}</span> },
    { key: 'type', header: 'Type', render: (r) => r.type.replace('_', ' ') },
    {
      key: 'status',
      header: 'Status',
      render: (r) => <StatusChip label={r.status} tone={STATUS_TONE[r.status] ?? 'neutral'} />,
    },
  ];

  return (
    <HQShell title="Estates">
      <div className="mb-4 flex items-center justify-end">
        <CasaButton href="/hq/estates/new">Onboard estate</CasaButton>
      </div>
      <DataTable
        columns={columns}
        rows={estates}
        rowKey={(r) => String(r.id)}
        emptyState={<EmptyState title="No estates yet" description="Onboard your first estate to begin." />}
      />
    </HQShell>
  );
}
