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
 * Community polls and AGM voting console (M7). Active and closed polls list here with
 * a persistent bulk-action bar. Certified polls show the frozen result; anonymous
 * ballots are unlinkable from voters. Inertia props are typed loosely; the list is
 * server-paginated.
 */

type PollStatus = 'open' | 'closed' | 'certified';

interface PollRow {
    id: number;
    question: string;
    mode: 'one_per_unit' | 'one_per_person';
    anonymous: boolean;
    status: PollStatus;
    closes_at?: string | null;
}

interface Props {
    polls?: PollRow[];
    summary?: { open: number; closed: number; certified: number };
    loading?: boolean;
    error?: string | null;
}

const STATUS_TONE: Record<PollStatus, 'positive' | 'pending' | 'neutral' | 'info'> = {
    open: 'positive',
    closed: 'neutral',
    certified: 'info',
};

const STATUS_LABEL: Record<PollStatus, string> = {
    open: 'Open',
    closed: 'Closed',
    certified: 'Certified',
};

const MODE_LABEL: Record<PollRow['mode'], string> = {
    one_per_unit: 'One per unit',
    one_per_person: 'One per person',
};

const FILTERS: Array<{ key: 'all' | PollStatus; label: string }> = [
    { key: 'all', label: 'All' },
    { key: 'open', label: 'Open' },
    { key: 'closed', label: 'Closed' },
    { key: 'certified', label: 'Certified' },
];

export default function PollsIndex({ polls = [], summary, loading = false, error = null }: Props) {
    const [filter, setFilter] = useState<'all' | PollStatus>('all');
    const [selected, setSelected] = useState<string[]>([]);

    const rows = filter === 'all' ? polls : polls.filter((p) => p.status === filter);

    const columns: Column<PollRow>[] = [
        { key: 'question', header: 'Question', sticky: true, render: (r) => r.question },
        { key: 'mode', header: 'Mode', render: (r) => MODE_LABEL[r.mode] },
        {
            key: 'anonymous',
            header: 'Ballot',
            render: (r) => <StatusChip label={r.anonymous ? 'Anonymous' : 'Named'} tone={r.anonymous ? 'info' : 'neutral'} size="sm" />,
        },
        {
            key: 'status',
            header: 'Status',
            render: (r) => <StatusChip label={STATUS_LABEL[r.status]} tone={STATUS_TONE[r.status]} />,
        },
    ];

    return (
        <>
            <Head title="Community Polls" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Community</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Polls and AGM Voting</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Open" value={String(summary.open)} tone="positive" />
                            <StatCard label="Closed" value={String(summary.closed)} />
                            <StatCard label="Certified" value={String(summary.certified)} tone="positive" />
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
                        <DataTable<PollRow>
                            columns={columns}
                            rows={rows}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            selectable
                            selectedKeys={selected}
                            onSelectionChange={setSelected}
                            bulkActions={
                                <>
                                    <CasaButton size="sm" variant="ghost">Close</CasaButton>
                                    <CasaButton size="sm" variant="ghost">Certify</CasaButton>
                                </>
                            }
                            emptyState={
                                <EmptyState
                                    title="No polls yet"
                                    description="Create a poll for an AGM vote or a quick pulse check. Choose one ballot per unit or per person, and certify the result when it closes."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
