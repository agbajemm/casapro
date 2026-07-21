import { Head } from '@inertiajs/react';
import { AmountText, GlassPanel, StatCard, StatusChip } from '@/design';
import { ConsoleShell } from '@/Layouts';

/*
 * Diaspora owner dashboard per unit (diaspora.md M12). Read-only aggregation:
 * occupancy, service charge, rent, open tickets, latest inspection and report.
 * Mirrors GET /owner/units/{unit}/dashboard.
 */

interface Dashboard {
    unit: { id: number; label: string; building?: string | null; floor?: number | null };
    occupancy: { status: string; role?: string | null; occupant_name?: string | null; starts_at?: string | null; ends_at?: string | null };
    service_charge: { state: string; balance_kobo: number; next_due?: string | null };
    rent: { amount_kobo: number; frequency?: string | null };
    open_tickets: { id: number; title: string; status: string; photo_count: number }[];
    latest_report?: { id: number; period: string; verdict: string } | null;
}

export default function OwnerDashboard({ dashboard }: { dashboard: Dashboard }) {
    const d = dashboard;

    return (
        <ConsoleShell title="Owner dashboard" role="manager">
            <Head title={`Unit ${d.unit.label}`} />
            <main className="mx-auto max-w-4xl space-y-6 p-6">
                <header>
                    <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">{d.unit.building ?? 'Unit'}</p>
                    <h1 className="font-display mt-1 text-3xl text-cp-porcelain">{d.unit.label}</h1>
                </header>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Occupancy"
                        value={<span className="font-display text-xl capitalize text-cp-porcelain">{d.occupancy.status}</span>}
                        hint={d.occupancy.occupant_name ?? undefined}
                        tone={d.occupancy.status === 'occupied' ? 'positive' : 'neutral'}
                    />
                    <StatCard
                        label="Service charge"
                        value={<AmountText kobo={d.service_charge.balance_kobo} size="lg" />}
                        tone={d.service_charge.balance_kobo > 0 ? 'warning' : 'positive'}
                        hint={d.service_charge.state}
                    />
                    <StatCard label="Rent" value={<AmountText kobo={d.rent.amount_kobo} size="lg" />} hint={d.rent.frequency ?? undefined} />
                    <StatCard
                        label="Latest report"
                        value={
                            d.latest_report ? (
                                <StatusChip
                                    label={d.latest_report.verdict}
                                    tone={d.latest_report.verdict === 'green' ? 'positive' : d.latest_report.verdict === 'red' ? 'critical' : 'pending'}
                                />
                            ) : (
                                <span className="text-cp-porcelain/50">None</span>
                            )
                        }
                        hint={d.latest_report?.period}
                    />
                </div>

                <GlassPanel tier={1} className="space-y-3 p-6">
                    <h2 className="font-display text-lg text-cp-porcelain">Open tickets</h2>
                    {d.open_tickets.length === 0 ? (
                        <p className="text-sm text-cp-porcelain/60">No open tickets on this unit.</p>
                    ) : (
                        d.open_tickets.map((t) => (
                            <div key={t.id} className="flex items-center justify-between gap-3">
                                <span className="text-sm text-cp-porcelain/85">{t.title}</span>
                                <StatusChip label={t.status.replace('_', ' ')} tone="info" />
                            </div>
                        ))
                    )}
                </GlassPanel>
            </main>
        </ConsoleShell>
    );
}
