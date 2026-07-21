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
 * Community marketplace moderation console (M7). Listings, reports and moderation
 * live here with a persistent bulk-action bar. The listing description (rich text)
 * renders ONLY through the SanitizedHtml primitive; raw HTML injection is never used
 * in this module. Hidden/removed listings are invisible to residents. Inertia props
 * are typed loosely; the list is server-paginated.
 */

type ListingStatus = 'approved' | 'hidden' | 'removed';

interface ListingRow {
    id: number;
    title: string;
    category?: string | null;
    price_kobo?: number | null;
    status: ListingStatus;
    description?: string | null;
    reports_count?: number;
}

interface Props {
    listings?: ListingRow[];
    summary?: { approved: number; reported: number; hidden: number };
    loading?: boolean;
    error?: string | null;
}

const STATUS_TONE: Record<ListingStatus, 'positive' | 'pending' | 'critical'> = {
    approved: 'positive',
    hidden: 'pending',
    removed: 'critical',
};

const STATUS_LABEL: Record<ListingStatus, string> = {
    approved: 'Approved',
    hidden: 'Hidden',
    removed: 'Removed',
};

const FILTERS: Array<{ key: 'all' | ListingStatus; label: string }> = [
    { key: 'all', label: 'All' },
    { key: 'approved', label: 'Approved' },
    { key: 'hidden', label: 'Hidden' },
    { key: 'removed', label: 'Removed' },
];

function naira(kobo?: number | null): string {
    if (kobo == null) return '-';
    return '₦' + (kobo / 100).toLocaleString('en-NG');
}

export default function MarketplaceIndex({ listings = [], summary, loading = false, error = null }: Props) {
    const [filter, setFilter] = useState<'all' | ListingStatus>('all');
    const [selected, setSelected] = useState<string[]>([]);

    const rows = filter === 'all' ? listings : listings.filter((l) => l.status === filter);

    const columns: Column<ListingRow>[] = [
        { key: 'title', header: 'Title', sticky: true, render: (r) => r.title },
        {
            key: 'description',
            header: 'Description',
            render: (r) => (r.description ? <SanitizedHtml html={r.description} className="line-clamp-2 text-sm" /> : <span className="text-cp-porcelain/40">No description</span>),
        },
        { key: 'category', header: 'Category', render: (r) => r.category ?? '-' },
        { key: 'price_kobo', header: 'Price', render: (r) => naira(r.price_kobo) },
        {
            key: 'reports_count',
            header: 'Reports',
            render: (r) =>
                r.reports_count && r.reports_count > 0 ? (
                    <StatusChip label={String(r.reports_count)} tone="critical" size="sm" />
                ) : (
                    <span className="text-cp-porcelain/40">0</span>
                ),
        },
        {
            key: 'status',
            header: 'Status',
            render: (r) => <StatusChip label={STATUS_LABEL[r.status]} tone={STATUS_TONE[r.status]} />,
        },
    ];

    return (
        <>
            <Head title="Community Marketplace" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Community</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Marketplace</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Approved" value={String(summary.approved)} tone="positive" />
                            <StatCard label="Reported" value={String(summary.reported)} tone={summary.reported > 0 ? 'warning' : 'neutral'} />
                            <StatCard label="Hidden" value={String(summary.hidden)} />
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
                        <DataTable<ListingRow>
                            columns={columns}
                            rows={rows}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            selectable
                            selectedKeys={selected}
                            onSelectionChange={setSelected}
                            bulkActions={
                                <>
                                    <CasaButton size="sm" variant="ghost">Approve</CasaButton>
                                    <CasaButton size="sm" variant="ghost">Hide</CasaButton>
                                    <CasaButton size="sm" variant="ghost">Remove</CasaButton>
                                </>
                            }
                            emptyState={
                                <EmptyState
                                    title="No listings to moderate"
                                    description="Resident marketplace listings appear here. Reported items rise to the top for review."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
