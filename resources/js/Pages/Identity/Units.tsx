import { ConsoleShell } from '@/Layouts';
import { DataTable, StatusChip, EmptyState, type Column } from '@/design';

interface UnitRow {
  id: number;
  block: string | null;
  floor: string | null;
  label: string;
  type: string | null;
  status: string;
  active_occupancy: { id: number; role: string; user_id: number | null } | null;
}

interface Props {
  units?: UnitRow[];
  approvalsCount?: number;
}

/** Estate console: units roster (identity.md 2.1). */
export default function Units({ units = [], approvalsCount = 0 }: Props) {
  const columns: Column<UnitRow>[] = [
    { key: 'label', header: 'Unit', sticky: true, render: (r) => <span className="text-cp-porcelain">{r.label}</span> },
    { key: 'block', header: 'Block', render: (r) => r.block ?? '—' },
    { key: 'floor', header: 'Floor', render: (r) => r.floor ?? '—' },
    { key: 'type', header: 'Type', render: (r) => (r.type ? r.type.replace('_', ' ') : '—') },
    {
      key: 'status',
      header: 'Status',
      render: (r) => (
        <StatusChip label={r.status} tone={r.status === 'occupied' ? 'positive' : 'neutral'} />
      ),
    },
  ];

  return (
    <ConsoleShell title="Units" role="manager" approvalsCount={approvalsCount}>
      <DataTable
        columns={columns}
        rows={units}
        rowKey={(r) => String(r.id)}
        emptyState={<EmptyState title="No units yet" description="Add a building, then create its units." />}
      />
    </ConsoleShell>
  );
}
