import { Head } from '@inertiajs/react';
import { useState } from 'react';
import {
    AmountText,
    CasaButton,
    Column,
    DataTable,
    EmptyState,
    GlassPanel,
    StatCard,
} from '@/design';

/*
 * Exceptions-first reconciliation (SYNTHESIS 2.4, binding). Auto-matched payments
 * collapse to a single count; only the unmatched land in the queue, each with a
 * one-tap Match / Reject. The console never scrolls a wall of matched rows.
 */

interface UnmatchedRow {
    payment_id: number;
    unit_id: number | null;
    amount: number;
    reference: string;
    received_at: string | null;
}

interface Props {
    autoMatchedCount?: number;
    unmatched?: UnmatchedRow[];
    loading?: boolean;
    onMatch?: (paymentId: number) => void;
    onReject?: (paymentId: number) => void;
}

export default function Reconciliation({
    autoMatchedCount = 0,
    unmatched = [],
    loading = false,
    onMatch,
    onReject,
}: Props) {
    const [busy, setBusy] = useState<number | null>(null);

    const act = (id: number, fn?: (id: number) => void) => {
        setBusy(id);
        fn?.(id);
        setBusy(null);
    };

    const columns: Column<UnmatchedRow>[] = [
        { key: 'reference', header: 'Reference', sticky: true, render: (r) => <span className="font-mono text-sm">{r.reference}</span> },
        { key: 'unit', header: 'Unit', render: (r) => (r.unit_id ? `Unit ${r.unit_id}` : 'Unknown') },
        { key: 'amount', header: 'Amount', align: 'right', render: (r) => <AmountText kobo={r.amount} /> },
        {
            key: 'received_at',
            header: 'Received',
            render: (r) => (r.received_at ? new Date(r.received_at).toLocaleString('en-NG', { timeZone: 'Africa/Lagos' }) : '—'),
        },
        {
            key: 'actions',
            header: 'Action',
            align: 'right',
            render: (r) => (
                <div className="flex justify-end gap-2">
                    <CasaButton size="sm" variant="positive" loading={busy === r.payment_id} onClick={() => act(r.payment_id, onMatch)}>
                        Match
                    </CasaButton>
                    <CasaButton size="sm" variant="ghost" onClick={() => act(r.payment_id, onReject)}>
                        Reject
                    </CasaButton>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Reconciliation" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-5xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Money</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Reconciliation</h1>
                        <p className="mt-2 text-sm text-cp-porcelain/70">
                            Matched payments are settled automatically. Only exceptions need you.
                        </p>
                    </header>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <StatCard label="Auto-matched this period" value={autoMatchedCount} tone="positive" hint="Settled without manual review" />
                        <StatCard label="Awaiting review" value={unmatched.length} tone={unmatched.length > 0 ? 'warning' : 'neutral'} />
                    </div>

                    <GlassPanel tier={1} className="p-0">
                        <DataTable<UnmatchedRow>
                            columns={columns}
                            rows={unmatched}
                            rowKey={(r) => String(r.payment_id)}
                            loading={loading}
                            emptyState={
                                <EmptyState
                                    title="Nothing to reconcile"
                                    description="Every payment has been matched to an invoice. You are all caught up."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
