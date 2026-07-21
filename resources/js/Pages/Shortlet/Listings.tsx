import { Head } from '@inertiajs/react';
import { AmountText, Column, DataTable, EmptyState, GlassPanel, StatusChip } from '@/design';
import { ConsoleShell } from '@/Layouts';

/*
 * Shortlet listings console (shortlet.md M10). Manager sees all estate listings;
 * an owner sees their own units. Status renders as color plus icon plus word.
 */

interface ListingRow {
    id: number;
    unit_id: number;
    title: string;
    status: 'draft' | 'pending_approval' | 'approved' | 'rejected';
    base_rate_kobo: number;
    min_nights: number;
}

const STATUS_TONE: Record<ListingRow['status'], 'positive' | 'pending' | 'critical' | 'neutral'> = {
    approved: 'positive',
    pending_approval: 'pending',
    rejected: 'critical',
    draft: 'neutral',
};

export default function Listings({ listings = [], loading = false }: { listings?: ListingRow[]; loading?: boolean }) {
    const columns: Column<ListingRow>[] = [
        { key: 'title', header: 'Listing', sticky: true, render: (r) => r.title },
        { key: 'unit', header: 'Unit', render: (r) => `Unit ${r.unit_id}` },
        { key: 'status', header: 'Status', render: (r) => <StatusChip label={r.status.replace('_', ' ')} tone={STATUS_TONE[r.status]} /> },
        { key: 'rate', header: 'Base rate / night', align: 'right', render: (r) => <AmountText kobo={r.base_rate_kobo} /> },
        { key: 'min', header: 'Min nights', align: 'right', render: (r) => r.min_nights },
    ];

    return (
        <ConsoleShell title="Shortlet listings" role="manager">
            <Head title="Shortlet listings" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Shortlet</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Listings</h1>
                    </header>
                    <GlassPanel tier={1} className="p-0">
                        <DataTable<ListingRow>
                            columns={columns}
                            rows={listings}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            emptyState={<EmptyState title="No listings yet" description="Opt a unit in to start hosting shortlet stays." />}
                        />
                    </GlassPanel>
                </div>
            </main>
        </ConsoleShell>
    );
}
