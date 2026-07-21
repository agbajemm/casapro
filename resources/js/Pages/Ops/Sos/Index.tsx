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
 * Security SOS console (M6). The alert list is the security surface for the shared
 * alert tree: raise happens at the Gate Station and panic button, acknowledge and
 * resolve happen here. Raiser PII is never rendered: the console shows an opaque
 * unit and source only (checklist item 6). Inertia props are typed loosely.
 */

type SosStatus = 'raised' | 'acknowledged' | 'resolved';

interface SosRow {
    id: number;
    source: 'panic' | 'gate_station' | 'ticket';
    unit_id: number | null;
    category: string;
    status: SosStatus;
    created_at: string | null;
}

interface Props {
    alerts?: SosRow[];
    summary?: { active: number; acknowledged: number; resolved_today: number };
    loading?: boolean;
}

const STATUS_TONE: Record<SosStatus, 'positive' | 'pending' | 'critical' | 'neutral'> = {
    raised: 'critical',
    acknowledged: 'pending',
    resolved: 'positive',
};

const STATUS_LABEL: Record<SosStatus, string> = {
    raised: 'Raised',
    acknowledged: 'Responding',
    resolved: 'Resolved',
};

const SOURCE_LABEL: Record<SosRow['source'], string> = {
    panic: 'Panic button',
    gate_station: 'Gate station',
    ticket: 'Emergency ticket',
};

export default function SosIndex({ alerts = [], summary, loading = false }: Props) {
    const [selected, setSelected] = useState<string[]>([]);

    const columns: Column<SosRow>[] = [
        {
            key: 'status',
            header: 'Status',
            sticky: true,
            render: (r) => <StatusChip label={STATUS_LABEL[r.status]} tone={STATUS_TONE[r.status]} solid={r.status === 'raised'} />,
        },
        { key: 'category', header: 'Category', render: (r) => r.category },
        { key: 'source', header: 'Source', render: (r) => SOURCE_LABEL[r.source] },
        { key: 'unit_id', header: 'Unit', render: (r) => (r.unit_id ? `Unit ${r.unit_id}` : '-') },
        {
            key: 'created_at',
            header: 'Raised',
            render: (r) =>
                r.created_at
                    ? new Date(r.created_at).toLocaleString('en-NG', { timeZone: 'Africa/Lagos' })
                    : '-',
        },
    ];

    return (
        <>
            <Head title="SOS Alerts" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-coral">Security</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">SOS Alerts</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Active" value={String(summary.active)} tone={summary.active > 0 ? 'warning' : 'positive'} />
                            <StatCard label="Responding" value={String(summary.acknowledged)} />
                            <StatCard label="Resolved today" value={String(summary.resolved_today)} tone="positive" />
                        </div>
                    )}

                    <GlassPanel tier={1} className="p-0">
                        <DataTable<SosRow>
                            columns={columns}
                            rows={alerts}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            selectable
                            selectedKeys={selected}
                            onSelectionChange={setSelected}
                            bulkActions={
                                <>
                                    <CasaButton size="sm" variant="positive">Acknowledge</CasaButton>
                                    <CasaButton size="sm" variant="ghost">Resolve</CasaButton>
                                </>
                            }
                            emptyState={
                                <EmptyState
                                    title="No active alerts"
                                    description="Panic-button and gate-station alerts appear here for security to acknowledge and resolve."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
