import { Head } from '@inertiajs/react';
import { AmountText, EmptyState, GlassPanel, StatCard } from '@/design';

/*
 * Resident consumption dashboard (M5). Shows the current prepaid balance and a
 * simple day-by-day series. The AI "runs out Thursday" forecast is rendered only
 * when the server includes it (AI enabled); otherwise the plain balance stands.
 */

interface SeriesPoint {
    at: string;
    consumption: number;
    cost: number;
}

interface Forecast {
    runs_out_at: string;
    confidence: number;
    ai_generated: boolean;
}

interface Props {
    type?: string;
    series?: SeriesPoint[];
    currentBalance?: number;
    forecast?: Forecast | null;
}

export default function Consumption({ type = 'power', series = [], currentBalance = 0, forecast = null }: Props) {
    const max = Math.max(1, ...series.map((p) => p.consumption));

    return (
        <>
            <Head title="Consumption" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-4xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Utilities</p>
                        <h1 className="font-display mt-1 text-3xl capitalize text-cp-porcelain">{type} consumption</h1>
                    </header>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <StatCard label="Current balance" value={<AmountText kobo={currentBalance} size="lg" />} tone={currentBalance > 0 ? 'neutral' : 'critical'} />
                        {forecast?.ai_generated && (
                            <StatCard
                                label="Estimated to last until"
                                value={new Date(forecast.runs_out_at).toLocaleDateString('en-NG', { weekday: 'long', timeZone: 'Africa/Lagos' })}
                                hint={`${Math.round(forecast.confidence * 100)}% confidence`}
                            />
                        )}
                    </div>

                    <GlassPanel tier={1} className="p-6">
                        <h2 className="text-sm font-semibold text-cp-porcelain/80">Daily use</h2>
                        {series.length === 0 ? (
                            <EmptyState title="No readings yet" description="Consumption appears here once meter readings are recorded." />
                        ) : (
                            <div className="mt-4 flex items-end gap-2" aria-label="Daily consumption chart">
                                {series.map((p) => (
                                    <div key={p.at} className="flex flex-1 flex-col items-center gap-2">
                                        <div
                                            className="w-full rounded-t bg-cp-jade/60"
                                            style={{ height: `${Math.max(4, (p.consumption / max) * 160)}px` }}
                                            title={`${p.consumption} units`}
                                        />
                                        <span className="font-mono text-[10px] text-cp-porcelain/50">
                                            {new Date(p.at).toLocaleDateString('en-NG', { day: 'numeric', month: 'short', timeZone: 'Africa/Lagos' })}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
