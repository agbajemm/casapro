import { Head } from '@inertiajs/react';
import { useState } from 'react';
import {
    Column,
    DataTable,
    EmptyState,
    GlassPanel,
    StatusChip,
    formatKobo,
} from '@/design';

/*
 * Amenities registry with an availability preview (M8). The registry is a DataTable;
 * selecting an amenity shows its slot calendar as StatusChips (open / full /
 * quiet_hours / closed). Quiet-hours slots are shown but flagged not-bookable, matching
 * the server rule. Props arrive via Inertia. All text renders as text, never raw HTML.
 */

type SlotState = 'open' | 'full' | 'quiet_hours' | 'closed';

interface AmenityRow {
    id: number;
    name: string;
    kind: string;
    location: string | null;
    status: 'active' | 'inactive';
    fee_kobo: number;
    capacity: number;
}

interface Slot {
    starts_at: string;
    ends_at: string;
    capacity: number;
    booked: number;
    state: SlotState;
}

interface Availability {
    amenity_id: number;
    slot_length_minutes: number;
    quiet_hours: { from: string | null; to: string | null };
    slots: Slot[];
}

interface Props {
    amenities?: AmenityRow[];
    availability?: Availability | null;
    loading?: boolean;
    error?: string | null;
}

const SLOT_TONE: Record<SlotState, 'positive' | 'pending' | 'critical' | 'neutral' | 'info'> = {
    open: 'positive',
    full: 'critical',
    quiet_hours: 'neutral',
    closed: 'neutral',
};

const SLOT_LABEL: Record<SlotState, string> = {
    open: 'Open',
    full: 'Full',
    quiet_hours: 'Quiet hours',
    closed: 'Closed',
};

function slotTime(iso: string): string {
    const d = new Date(iso);
    return Number.isNaN(d.getTime()) ? '-' : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

export default function AmenitiesIndex({ amenities = [], availability = null, loading = false, error = null }: Props) {
    const [selectedId, setSelectedId] = useState<number | null>(availability?.amenity_id ?? null);

    const columns: Column<AmenityRow>[] = [
        { key: 'name', header: 'Amenity', sticky: true, render: (r) => r.name },
        { key: 'kind', header: 'Kind', render: (r) => r.kind },
        { key: 'location', header: 'Location', render: (r) => r.location ?? '-' },
        { key: 'capacity', header: 'Capacity', align: 'right', render: (r) => String(r.capacity) },
        { key: 'fee_kobo', header: 'Fee', align: 'right', render: (r) => (r.fee_kobo > 0 ? formatKobo(r.fee_kobo) : 'Free') },
        {
            key: 'status',
            header: 'Status',
            render: (r) => (
                <StatusChip
                    label={r.status === 'active' ? 'Active' : 'Inactive'}
                    tone={r.status === 'active' ? 'positive' : 'neutral'}
                    size="sm"
                />
            ),
        },
    ];

    const preview = availability && (selectedId === null || availability.amenity_id === selectedId) ? availability : null;

    return (
        <>
            <Head title="Amenities" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Amenities</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Registry</h1>
                    </header>

                    {error && (
                        <GlassPanel tier={1} className="p-4">
                            <StatusChip label="Could not load amenities" tone="critical" />
                            <p className="mt-2 text-sm text-cp-porcelain/70">{error}</p>
                        </GlassPanel>
                    )}

                    <GlassPanel tier={1} className="p-0">
                        <DataTable<AmenityRow>
                            columns={columns}
                            rows={amenities}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            emptyState={
                                <EmptyState
                                    title="No amenities yet"
                                    description="Add a pool, gym, hall or EV bay to open it for resident bookings."
                                />
                            }
                        />
                    </GlassPanel>

                    <GlassPanel tier={1} className="p-6">
                        <div className="flex items-center justify-between">
                            <h2 className="font-display text-xl text-cp-porcelain">Availability preview</h2>
                            {preview && (
                                <span className="text-xs text-cp-porcelain/60">
                                    {preview.slot_length_minutes} min slots
                                    {preview.quiet_hours.from && preview.quiet_hours.to
                                        ? ` · quiet ${preview.quiet_hours.from}-${preview.quiet_hours.to}`
                                        : ''}
                                </span>
                            )}
                        </div>

                        {preview && preview.slots.length > 0 ? (
                            <div className="mt-4 flex flex-wrap gap-2">
                                {preview.slots.map((s) => (
                                    <span key={s.starts_at} className="inline-flex flex-col items-start gap-1 rounded-xl border border-white/10 p-2">
                                        <span className="text-xs text-cp-porcelain/70">{slotTime(s.starts_at)}</span>
                                        <StatusChip label={SLOT_LABEL[s.state]} tone={SLOT_TONE[s.state]} size="sm" />
                                        <span className="text-[11px] text-cp-porcelain/50">{s.booked}/{s.capacity}</span>
                                    </span>
                                ))}
                            </div>
                        ) : (
                            <p className="mt-4 text-sm text-cp-porcelain/60">Select an amenity to preview its calendar.</p>
                        )}
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
