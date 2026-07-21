import { Head } from '@inertiajs/react';
import { AmountText, GlassPanel, StatCard, Timeline } from '@/design';
import { ConsoleShell } from '@/Layouts';

/*
 * Deposit statement, both-sides view (deposits.md M11). The same figures and
 * evidence render to estate and resident/stayer alike; policy scopes access, not
 * field visibility. Mirrors GET /deposits/{deposit}/statement.
 */

interface Statement {
    deposit_id: number;
    required_kobo: number;
    collected_kobo: number;
    held_kobo: number;
    deductions: { reason: string; amount_kobo: number; evidence_count: number }[];
    deducted_kobo: number;
    refunded_kobo: number;
    balance_kobo: number;
    timeline: { at: string; event: string }[];
}

export default function Statement({ statement }: { statement: Statement }) {
    const s = statement;

    return (
        <ConsoleShell title="Deposit statement" role="accountant">
            <Head title={`Deposit ${s.deposit_id}`} />
            <main className="mx-auto max-w-3xl space-y-6 p-6">
                <header>
                    <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Deposit {s.deposit_id}</p>
                    <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Statement</h1>
                    <p className="mt-1 text-xs text-cp-porcelain/60">Both parties see identical figures and evidence.</p>
                </header>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard label="Held" value={<AmountText kobo={s.held_kobo} size="lg" />} />
                    <StatCard label="Deducted" value={<AmountText kobo={s.deducted_kobo} size="lg" />} tone={s.deducted_kobo > 0 ? 'warning' : 'neutral'} />
                    <StatCard label="Refundable balance" value={<AmountText kobo={s.balance_kobo} size="lg" />} tone="positive" />
                </div>

                <GlassPanel tier={1} className="space-y-3 p-6">
                    <h2 className="font-display text-lg text-cp-porcelain">Deductions</h2>
                    {s.deductions.length === 0 ? (
                        <p className="text-sm text-cp-porcelain/60">No deductions. The full deposit is refundable.</p>
                    ) : (
                        s.deductions.map((d, i) => (
                            <div key={i} className="flex items-center justify-between gap-3 border-b border-white/10 pb-2 last:border-0">
                                <div>
                                    <p className="text-sm text-cp-porcelain/85">{d.reason}</p>
                                    <p className="text-xs text-cp-porcelain/50">{d.evidence_count} photo(s) of evidence</p>
                                </div>
                                <AmountText kobo={d.amount_kobo} tone="negative" signed />
                            </div>
                        ))
                    )}
                </GlassPanel>

                <GlassPanel tier={1} className="p-6">
                    <h2 className="mb-3 font-display text-lg text-cp-porcelain">Timeline</h2>
                    <Timeline
                        items={s.timeline.map((t, i) => ({
                            id: String(i),
                            title: t.event.replace('_', ' '),
                            time: new Date(t.at).toLocaleString('en-NG', { timeZone: 'Africa/Lagos', dateStyle: 'medium', timeStyle: 'short' }),
                        }))}
                    />
                </GlassPanel>
            </main>
        </ConsoleShell>
    );
}
