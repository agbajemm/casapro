import { Head } from '@inertiajs/react';
import { useState } from 'react';
import {
    CasaButton,
    Column,
    DataTable,
    EmptyState,
    GlassPanel,
    StatCard,
    StatusChip,
} from '@/design';

/*
 * Operations tickets console (M6). DataTable is first-class: sticky header, status
 * filters, a persistent bulk-action bar for triage. Status renders through
 * StatusChip (color plus icon plus word, never color alone). Props arrive via
 * Inertia and are typed loosely; the list is server-paginated.
 */

type TicketStatus = 'open' | 'in_progress' | 'resolved' | 'closed';

interface TicketRow {
    id: number;
    reference: string | null;
    unit_id: number | null;
    category: string;
    priority: 'low' | 'normal' | 'high' | 'emergency';
    title: string;
    status: TicketStatus;
    sla?: { respond_by: string | null; resolve_by: string | null; breached: boolean };
    rating_stars?: number | null;
}

interface Props {
    tickets?: TicketRow[];
    summary?: { open: number; breaching: number; closed: number };
    loading?: boolean;
}

const STATUS_TONE: Record<TicketStatus, 'positive' | 'pending' | 'critical' | 'neutral' | 'info'> = {
    open: 'pending',
    in_progress: 'info',
    resolved: 'positive',
    closed: 'neutral',
};

const STATUS_LABEL: Record<TicketStatus, string> = {
    open: 'Open',
    in_progress: 'In progress',
    resolved: 'Resolved',
    closed: 'Closed',
};

const FILTERS: Array<{ key: 'all' | TicketStatus; label: string }> = [
    { key: 'all', label: 'All' },
    { key: 'open', label: 'Open' },
    { key: 'in_progress', label: 'In progress' },
    { key: 'resolved', label: 'Resolved' },
    { key: 'closed', label: 'Closed' },
];

export default function TicketsIndex({ tickets = [], summary, loading = false }: Props) {
    const [filter, setFilter] = useState<'all' | TicketStatus>('all');
    const [selected, setSelected] = useState<string[]>([]);

    const rows = filter === 'all' ? tickets : tickets.filter((t) => t.status === filter);

    const columns: Column<TicketRow>[] = [
        { key: 'reference', header: 'Ref', sticky: true, render: (r) => r.reference ?? `#${r.id}` },
        { key: 'title', header: 'Title', render: (r) => r.title },
        { key: 'category', header: 'Category', render: (r) => r.category },
        {
            key: 'priority',
            header: 'Priority',
            render: (r) => (
                <StatusChip
                    label={r.priority}
                    tone={r.priority === 'emergency' ? 'critical' : r.priority === 'high' ? 'pending' : 'neutral'}
                    size="sm"
                />
            ),
        },
        {
            key: 'status',
            header: 'Status',
            render: (r) => <StatusChip label={STATUS_LABEL[r.status]} tone={STATUS_TONE[r.status]} />,
        },
        {
            key: 'sla',
            header: 'SLA',
            render: (r) =>
                r.sla?.breached ? (
                    <StatusChip label="Breached" tone="critical" size="sm" />
                ) : (
                    <StatusChip label="On track" tone="positive" size="sm" />
                ),
        },
    ];

    return (
        <>
            <Head title="Operations Tickets" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Operations</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Maintenance Tickets</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Open" value={String(summary.open)} />
                            <StatCard label="Breaching SLA" value={String(summary.breaching)} tone={summary.breaching > 0 ? 'warning' : 'neutral'} />
                            <StatCard label="Closed" value={String(summary.closed)} tone="positive" />
                        </div>
                    )}

                    <div className="flex flex-wrap gap-2">
                        {FILTERS.map((f) => (
                            <button
                                key={f.key}
                                type="button"
                                onClick={() => setFilter(f.key)}
                                className={
                                    'rounded-full px-3 py-1 text-sm transition-colors ' +
                                    (filter === f.key ? 'bg-cp-gold text-cp-ink' : 'border border-white/15 text-cp-porcelain/70 hover:text-cp-porcelain')
                                }
                            >
                                {f.label}
                            </button>
                        ))}
                    </div>

                    <GlassPanel tier={1} className="p-0">
                        <DataTable<TicketRow>
                            columns={columns}
                            rows={rows}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            selectable
                            selectedKeys={selected}
                            onSelectionChange={setSelected}
                            bulkActions={
                                <>
                                    <CasaButton size="sm" variant="ghost">Assign</CasaButton>
                                    <CasaButton size="sm" variant="ghost">Change status</CasaButton>
                                </>
                            }
                            emptyState={
                                <EmptyState
                                    title="No tickets in this view"
                                    description="New maintenance requests from residents land here for triage."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
