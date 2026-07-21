import { Head } from '@inertiajs/react';
import { useState } from 'react';
import {
    CasaButton,
    Column,
    DataTable,
    EmptyState,
    GlassPanel,
    SanitizedHtml,
    StatCard,
    StatusChip,
} from '@/design';

/*
 * Community broadcasts console (M7). Management composes once and fans out to in-app
 * + email. DataTable is first-class with a persistent bulk-action bar. Rich text
 * (the broadcast body preview) renders ONLY through the SanitizedHtml primitive; raw
 * HTML injection is never used in this module. Inertia props are typed loosely; the
 * list is server-paginated.
 */

type BroadcastStatus = 'draft' | 'sent';

interface BroadcastRow {
    id: number;
    title: string;
    status: BroadcastStatus;
    body?: string | null;
    recipient_count?: number | null;
    sent_at?: string | null;
    created_at?: string | null;
}

interface Props {
    broadcasts?: BroadcastRow[];
    summary?: { drafts: number; sent: number; recipients: number };
    loading?: boolean;
    error?: string | null;
}

const STATUS_TONE: Record<BroadcastStatus, 'neutral' | 'positive'> = {
    draft: 'neutral',
    sent: 'positive',
};

const STATUS_LABEL: Record<BroadcastStatus, string> = {
    draft: 'Draft',
    sent: 'Sent',
};

const FILTERS: Array<{ key: 'all' | BroadcastStatus; label: string }> = [
    { key: 'all', label: 'All' },
    { key: 'draft', label: 'Drafts' },
    { key: 'sent', label: 'Sent' },
];

export default function BroadcastsIndex({ broadcasts = [], summary, loading = false, error = null }: Props) {
    const [filter, setFilter] = useState<'all' | BroadcastStatus>('all');
    const [selected, setSelected] = useState<string[]>([]);

    const rows = filter === 'all' ? broadcasts : broadcasts.filter((b) => b.status === filter);

    const columns: Column<BroadcastRow>[] = [
        { key: 'title', header: 'Title', sticky: true, render: (r) => r.title },
        {
            key: 'body',
            header: 'Preview',
            render: (r) => (r.body ? <SanitizedHtml html={r.body} className="line-clamp-2 text-sm" /> : <span className="text-cp-porcelain/40">No body</span>),
        },
        {
            key: 'status',
            header: 'Status',
            render: (r) => <StatusChip label={STATUS_LABEL[r.status]} tone={STATUS_TONE[r.status]} />,
        },
        { key: 'recipient_count', header: 'Recipients', render: (r) => String(r.recipient_count ?? '-') },
    ];

    return (
        <>
            <Head title="Community Broadcasts" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Community</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Broadcasts</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Drafts" value={String(summary.drafts)} />
                            <StatCard label="Sent" value={String(summary.sent)} tone="positive" />
                            <StatCard label="Recipients reached" value={String(summary.recipients)} />
                        </div>
                    )}

                    {error && (
                        <GlassPanel tier={1} className="border border-cp-coral/40 p-4 text-cp-coral">
                            {error}
                        </GlassPanel>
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
                        <DataTable<BroadcastRow>
                            columns={columns}
                            rows={rows}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            selectable
                            selectedKeys={selected}
                            onSelectionChange={setSelected}
                            bulkActions={
                                <>
                                    <CasaButton size="sm" variant="ghost">Send</CasaButton>
                                    <CasaButton size="sm" variant="ghost">Archive</CasaButton>
                                </>
                            }
                            emptyState={
                                <EmptyState
                                    title="No broadcasts yet"
                                    description="Compose a broadcast to reach residents in-app and by email. Preview the audience before you send."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
