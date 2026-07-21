import { Head } from '@inertiajs/react';
import {
    AmountText,
    Column,
    DataTable,
    EmptyState,
    GlassPanel,
    StatCard,
    StatusChip,
} from '@/design';

/*
 * Console invoices list (M4). Money renders through AmountText (kobo-aware, mono),
 * status through StatusChip (color plus icon plus word, never color alone).
 * Empty and loading states are designed, not blank.
 */

interface InvoiceRow {
    id: number;
    unit_label: string | null;
    unit_id: number;
    status: 'issued' | 'partial' | 'paid' | 'overdue' | 'void' | 'draft';
    amount: number;
    balance: number;
    due_at: string | null;
}

interface Props {
    invoices?: InvoiceRow[];
    summary?: { billed: number; collected: number; outstanding: number };
    loading?: boolean;
}

const STATUS_TONE: Record<InvoiceRow['status'], 'positive' | 'pending' | 'critical' | 'neutral' | 'info'> = {
    paid: 'positive',
    partial: 'info',
    issued: 'neutral',
    overdue: 'critical',
    void: 'neutral',
    draft: 'pending',
};

export default function Invoices({ invoices = [], summary, loading = false }: Props) {
    const columns: Column<InvoiceRow>[] = [
        { key: 'unit', header: 'Unit', sticky: true, render: (r) => r.unit_label ?? `Unit ${r.unit_id}` },
        { key: 'status', header: 'Status', render: (r) => <StatusChip label={r.status} tone={STATUS_TONE[r.status]} /> },
        { key: 'amount', header: 'Amount', align: 'right', render: (r) => <AmountText kobo={r.amount} /> },
        { key: 'balance', header: 'Balance', align: 'right', render: (r) => <AmountText kobo={r.balance} tone={r.balance > 0 ? 'negative' : 'default'} /> },
        {
            key: 'due_at',
            header: 'Due',
            render: (r) => (r.due_at ? new Date(r.due_at).toLocaleDateString('en-NG', { timeZone: 'Africa/Lagos' }) : '—'),
        },
    ];

    return (
        <>
            <Head title="Invoices" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Billing</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Invoices</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Billed this cycle" value={<AmountText kobo={summary.billed} size="lg" />} />
                            <StatCard label="Collected" value={<AmountText kobo={summary.collected} size="lg" />} tone="positive" />
                            <StatCard label="Outstanding" value={<AmountText kobo={summary.outstanding} size="lg" />} tone={summary.outstanding > 0 ? 'warning' : 'neutral'} />
                        </div>
                    )}

                    <GlassPanel tier={1} className="p-0">
                        <DataTable<InvoiceRow>
                            columns={columns}
                            rows={invoices}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            emptyState={
                                <EmptyState
                                    title="No invoices yet"
                                    description="Generate a billing cycle to issue invoices to units."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
