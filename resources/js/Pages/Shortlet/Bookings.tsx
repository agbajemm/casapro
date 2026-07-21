import { Head } from '@inertiajs/react';
import { Column, DataTable, EmptyState, GlassPanel, StatusChip } from '@/design';
import { ConsoleShell } from '@/Layouts';

/*
 * Shortlet bookings console (shortlet.md M10). Verification and lifecycle status
 * render as color plus icon plus word (never color alone).
 */

interface BookingRow {
    id: number;
    unit_id: number;
    stayer_name?: string;
    status: 'confirmed' | 'checked_in' | 'checked_out' | 'cancelled';
    check_in: string;
    check_out: string;
    nights: number;
    verification_state: 'not_started' | 'pending' | 'verified' | 'rejected';
}

const STATUS_TONE: Record<BookingRow['status'], 'positive' | 'pending' | 'neutral' | 'critical'> = {
    checked_in: 'positive',
    confirmed: 'pending',
    checked_out: 'neutral',
    cancelled: 'critical',
};

const VERIFY_TONE: Record<BookingRow['verification_state'], 'positive' | 'pending' | 'neutral' | 'critical'> = {
    verified: 'positive',
    pending: 'pending',
    not_started: 'neutral',
    rejected: 'critical',
};

export default function Bookings({ bookings = [], loading = false }: { bookings?: BookingRow[]; loading?: boolean }) {
    const columns: Column<BookingRow>[] = [
        { key: 'stayer', header: 'Stayer', sticky: true, render: (r) => r.stayer_name ?? `Booking ${r.id}` },
        { key: 'unit', header: 'Unit', render: (r) => `Unit ${r.unit_id}` },
        { key: 'dates', header: 'Dates', render: (r) => `${r.check_in} to ${r.check_out} (${r.nights}n)` },
        { key: 'status', header: 'Status', render: (r) => <StatusChip label={r.status.replace('_', ' ')} tone={STATUS_TONE[r.status]} /> },
        { key: 'verify', header: 'Identity', render: (r) => <StatusChip label={r.verification_state.replace('_', ' ')} tone={VERIFY_TONE[r.verification_state]} /> },
    ];

    return (
        <ConsoleShell title="Shortlet bookings" role="manager">
            <Head title="Shortlet bookings" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Shortlet</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Bookings</h1>
                    </header>
                    <GlassPanel tier={1} className="p-0">
                        <DataTable<BookingRow>
                            columns={columns}
                            rows={bookings}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            emptyState={<EmptyState title="No bookings yet" description="Create a booking to send a stayer their direct check-in link." />}
                        />
                    </GlassPanel>
                </div>
            </main>
        </ConsoleShell>
    );
}
