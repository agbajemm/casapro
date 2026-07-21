import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { ConsoleShell } from '@/Layouts';
import { AmountText, CasaButton, GlassPanel, SegmentedControl, StatusChip } from '@/design';

/*
 * Diaspora Owner Report (SYNTHESIS 2.4, binding): verdict-first inverted pyramid,
 * one-line status, KPI strip, narrative, one explicit needs-attention block, and
 * evidence one tap away. NGN default with a rate-stamped USD toggle; the FX rate
 * is stamped on the report so figures never drift. Mirrors GET /owner/reports/{id}.
 */

interface Kpi {
    label: string;
    value?: string | number;
    value_kobo?: number;
    value_usd?: string;
    display?: string;
    tone?: 'positive' | 'neutral' | 'warning' | 'critical';
}

interface Report {
    id: number;
    unit_id: number;
    period: string;
    issued_at: string;
    verdict: { state: 'green' | 'amber' | 'red'; line: string };
    kpi_strip: Kpi[];
    narrative: string;
    needs_attention: { item: string; severity: string; evidence_ref?: string }[];
    evidence: { kind: string; id?: number; url?: string | null; captured_at?: string }[];
    fx: { base: string; quote: string; rate: number; rate_stamped_at: string };
    generated_by: string;
    label: string;
}

const VERDICT_TONE: Record<Report['verdict']['state'], 'positive' | 'warning' | 'critical'> = {
    green: 'positive',
    amber: 'warning',
    red: 'critical',
};

export default function OwnerReport({ report }: { report: Report }) {
    const [currency, setCurrency] = useState<'ngn' | 'usd'>('ngn');
    const rate = report.fx?.rate ?? 0;

    return (
        <ConsoleShell title="Owner report" role="manager">
            <Head title={`Owner report ${report.period}`} />
            <main className="mx-auto max-w-3xl space-y-6 p-6">
                <header className="flex items-center justify-between">
                    <div>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">{report.period}</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Owner report</h1>
                        <p className="mt-1 text-xs text-cp-porcelain/60">{report.label} by {report.generated_by}</p>
                    </div>
                    <SegmentedControl
                        options={[
                            { value: 'ngn', label: 'NGN' },
                            { value: 'usd', label: 'USD' },
                        ]}
                        value={currency}
                        onChange={(v) => setCurrency(v as 'ngn' | 'usd')}
                    />
                </header>

                {/* Verdict: the one-line status, color plus icon plus word. */}
                <GlassPanel tier={2} className="space-y-3 p-6">
                    <StatusChip label={report.verdict.state} tone={VERDICT_TONE[report.verdict.state]} solid />
                    <p className="font-display text-2xl leading-snug text-cp-porcelain">{report.verdict.line}</p>
                </GlassPanel>

                {/* KPI strip. */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {report.kpi_strip.map((kpi) => (
                        <GlassPanel key={kpi.label} tier={1} className="p-4">
                            <p className="text-xs uppercase tracking-wider text-cp-porcelain/60">{kpi.label}</p>
                            <div className="mt-2 font-display text-xl text-cp-porcelain">
                                {typeof kpi.value_kobo === 'number' ? (
                                    <AmountText
                                        kobo={kpi.value_kobo}
                                        currency={currency === 'usd' ? 'USD' : 'NGN'}
                                        rate={currency === 'usd' ? rate : undefined}
                                    />
                                ) : (
                                    (kpi.display ?? kpi.value)
                                )}
                            </div>
                        </GlassPanel>
                    ))}
                </div>

                {/* Narrative. */}
                <GlassPanel tier={1} className="p-6">
                    <p className="leading-relaxed text-cp-porcelain/85">{report.narrative}</p>
                </GlassPanel>

                {/* Needs attention: always present, identical layout every month. */}
                <GlassPanel tier={1} className="space-y-3 p-6">
                    <h2 className="font-display text-lg text-cp-porcelain">Needs your attention</h2>
                    {report.needs_attention.length === 0 ? (
                        <p className="text-sm text-cp-porcelain/60">Nothing needs your attention this month.</p>
                    ) : (
                        report.needs_attention.map((n, i) => (
                            <div key={i} className="flex items-center justify-between gap-3">
                                <span className="text-sm text-cp-porcelain/85">{n.item}</span>
                                <StatusChip label={n.severity} tone={n.severity === 'low' ? 'neutral' : 'warning'} />
                            </div>
                        ))
                    )}
                </GlassPanel>

                {/* Evidence: one tap away, never inlined raw. */}
                {report.evidence.length > 0 && (
                    <GlassPanel tier={1} className="space-y-2 p-6">
                        <h2 className="font-display text-lg text-cp-porcelain">Evidence</h2>
                        <div className="flex flex-wrap gap-2">
                            {report.evidence.map((e, i) => (
                                <CasaButton key={i} variant="ghost" size="sm" href={e.url ?? '#'}>
                                    {e.kind}
                                </CasaButton>
                            ))}
                        </div>
                    </GlassPanel>
                )}

                {currency === 'usd' && (
                    <p className="text-center text-xs text-cp-porcelain/50">
                        USD figures use the rate stamped when this report was issued ({report.fx.base}/{report.fx.quote} {report.fx.rate}).
                    </p>
                )}
            </main>
        </ConsoleShell>
    );
}
