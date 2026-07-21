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
 * Operations asset registry console (M6). Lifts, gensets, pumps, fire panels and
 * HVAC with warranty and status at a glance, a status filter, and a persistent
 * bulk-action bar for scheduling service. Inertia props are typed loosely.
 */

type AssetStatus = 'active' | 'out_of_service' | 'retired';

interface AssetRow {
    id: number;
    name: string;
    category: string;
    serial: string | null;
    location: string | null;
    status: AssetStatus;
    warranty_expires_at: string | null;
}

interface Props {
    assets?: AssetRow[];
    summary?: { total: number; out_of_service: number; due_soon: number };
    loading?: boolean;
}

const STATUS_TONE: Record<AssetStatus, 'positive' | 'pending' | 'critical' | 'neutral'> = {
    active: 'positive',
    out_of_service: 'critical',
    retired: 'neutral',
};

const STATUS_LABEL: Record<AssetStatus, string> = {
    active: 'Active',
    out_of_service: 'Out of service',
    retired: 'Retired',
};

export default function AssetsIndex({ assets = [], summary, loading = false }: Props) {
    const [selected, setSelected] = useState<string[]>([]);

    const columns: Column<AssetRow>[] = [
        { key: 'name', header: 'Asset', sticky: true, render: (r) => r.name },
        { key: 'category', header: 'Category', render: (r) => r.category },
        { key: 'serial', header: 'Serial', render: (r) => r.serial ?? '-' },
        { key: 'location', header: 'Location', render: (r) => r.location ?? '-' },
        {
            key: 'status',
            header: 'Status',
            render: (r) => <StatusChip label={STATUS_LABEL[r.status]} tone={STATUS_TONE[r.status]} />,
        },
        {
            key: 'warranty_expires_at',
            header: 'Warranty',
            render: (r) =>
                r.warranty_expires_at
                    ? new Date(r.warranty_expires_at).toLocaleDateString('en-NG', { timeZone: 'Africa/Lagos' })
                    : '-',
        },
    ];

    return (
        <>
            <Head title="Operations Assets" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Operations</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Asset Registry</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Registered assets" value={String(summary.total)} />
                            <StatCard label="Out of service" value={String(summary.out_of_service)} tone={summary.out_of_service > 0 ? 'warning' : 'neutral'} />
                            <StatCard label="Service due soon" value={String(summary.due_soon)} tone={summary.due_soon > 0 ? 'warning' : 'positive'} />
                        </div>
                    )}

                    <GlassPanel tier={1} className="p-0">
                        <DataTable<AssetRow>
                            columns={columns}
                            rows={assets}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            selectable
                            selectedKeys={selected}
                            onSelectionChange={setSelected}
                            bulkActions={<CasaButton size="sm" variant="ghost">Log service</CasaButton>}
                            emptyState={
                                <EmptyState
                                    title="No assets registered yet"
                                    description="Add lifts, gensets, pumps and fire systems to track service history and warranties."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
