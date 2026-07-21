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
 * Amenities reservations console (M8). DataTable with a persistent bulk-action bar for
 * triage, plus loading and error states. Status renders through StatusChip (color plus
 * icon plus word, never color alone). Props arrive via Inertia; the list is server-
 * paginated and server-authoritative. All text renders as text, never as raw HTML.
 */

type ReservationStatus = 'pending_payment' | 'confirmed' | 'cancelled' | 'checked_in';

interface ReservationRow {
    id: number;
    amenity_id: number;
    unit_id: number | null;
    user_id: number | null;
    status: ReservationStatus;
    starts_at: string | null;
    ends_at: string | null;
    party_size: number;
}

interface Props {
    reservations?: ReservationRow[];
    summary?: { pending: number; confirmed: number; checked_in: number };
    loading?: boolean;
    error?: string | null;
}

const STATUS_TONE: Record<ReservationStatus, 'positive' | 'pending' | 'critical' | 'neutral' | 'info'> = {
    pending_payment: 'pending',
    confirmed: 'positive',
    cancelled: 'neutral',
    checked_in: 'info',
};

const STATUS_LABEL: Record<ReservationStatus, string> = {
    pending_payment: 'Pending payment',
    confirmed: 'Confirmed',
    cancelled: 'Cancelled',
    checked_in: 'Checked in',
};

const FILTERS: Array<{ key: 'all' | ReservationStatus; label: string }> = [
    { key: 'all', label: 'All' },
    { key: 'pending_payment', label: 'Pending' },
    { key: 'confirmed', label: 'Confirmed' },
    { key: 'checked_in', label: 'Checked in' },
    { key: 'cancelled', label: 'Cancelled' },
];

function formatWindow(startsAt: string | null): string {
    if (!startsAt) return '-';
    const d = new Date(startsAt);
    return Number.isNaN(d.getTime()) ? '-' : d.toLocaleString();
}

export default function ReservationsIndex({ reservations = [], summary, loading = false, error = null }: Props) {
    const [filter, setFilter] = useState<'all' | ReservationStatus>('all');
    const [selected, setSelected] = useState<string[]>([]);

    const rows = filter === 'all' ? reservations : reservations.filter((r) => r.status === filter);

    const columns: Column<ReservationRow>[] = [
        { key: 'id', header: 'Ref', sticky: true, render: (r) => `#${r.id}` },
        { key: 'amenity_id', header: 'Amenity', render: (r) => `Amenity ${r.amenity_id}` },
        { key: 'unit_id', header: 'Unit', render: (r) => (r.unit_id ? `Unit ${r.unit_id}` : '-') },
        { key: 'starts_at', header: 'When', render: (r) => formatWindow(r.starts_at) },
        { key: 'party_size', header: 'Guests', align: 'right', render: (r) => String(r.party_size) },
        {
            key: 'status',
            header: 'Status',
            render: (r) => <StatusChip label={STATUS_LABEL[r.status]} tone={STATUS_TONE[r.status]} />,
        },
    ];

    return (
        <>
            <Head title="Amenity Reservations" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Amenities</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Reservations</h1>
                    </header>

                    {summary && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <StatCard label="Pending payment" value={String(summary.pending)} tone={summary.pending > 0 ? 'warning' : 'neutral'} />
                            <StatCard label="Confirmed" value={String(summary.confirmed)} tone="positive" />
                            <StatCard label="Checked in" value={String(summary.checked_in)} />
                        </div>
                    )}

                    {error && (
                        <GlassPanel tier={1} className="p-4">
                            <StatusChip label="Could not load reservations" tone="critical" />
                            <p className="mt-2 text-sm text-cp-porcelain/70">{error}</p>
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
                        <DataTable<ReservationRow>
                            columns={columns}
                            rows={rows}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            selectable
                            selectedKeys={selected}
                            onSelectionChange={setSelected}
                            bulkActions={
                                <>
                                    <CasaButton size="sm" variant="ghost">Check in</CasaButton>
                                    <CasaButton size="sm" variant="ghost">Cancel</CasaButton>
                                </>
                            }
                            emptyState={
                                <EmptyState
                                    title="No reservations in this view"
                                    description="Amenity bookings from residents land here for the console to manage."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
