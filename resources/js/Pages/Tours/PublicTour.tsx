import { Head } from '@inertiajs/react';
import { AmountText, CasaButton, GlassPanel, StatusChip } from '@/design';

/*
 * Public estate tour page (tours.md M13). NO-TENANT, opt-in per estate. Gallery,
 * amenities, available units (a strict public subset), virtual tour embeds, and
 * the tour request entry point. Mirrors GET /tour/{estateSlug}.
 */

interface TourData {
    estate: { slug: string; name: string; type: string; accent: string };
    gallery: { url: string; caption?: string }[];
    amenities: string[];
    available_units: { id: number; label?: string; bedrooms?: string; floor?: number; asking_rent_kobo?: number; asking_period?: string }[];
    virtual_tours: { kind: string; embed_url: string }[];
    concierge_enabled: boolean;
}

export default function PublicTour({ tour }: { tour: TourData }) {
    return (
        <div className="cp-ambient min-h-screen">
            <Head title={`Tour ${tour.estate.name}`} />
            <main className="mx-auto max-w-4xl space-y-8 p-6">
                <header className="space-y-2 pt-8">
                    <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Private tour</p>
                    <h1 className="font-display text-4xl text-cp-porcelain">{tour.estate.name}</h1>
                    <div className="flex flex-wrap gap-2 pt-2">
                        {tour.amenities.map((a) => (
                            <StatusChip key={a} label={a} tone="info" />
                        ))}
                    </div>
                </header>

                {tour.available_units.length > 0 && (
                    <section className="space-y-4">
                        <h2 className="font-display text-2xl text-cp-porcelain">Available now</h2>
                        <div className="grid gap-4 sm:grid-cols-2">
                            {tour.available_units.map((u) => (
                                <GlassPanel key={u.id} tier={1} className="space-y-2 p-5">
                                    <p className="font-display text-lg text-cp-porcelain">{u.label ?? `Unit ${u.id}`}</p>
                                    <p className="text-xs text-cp-porcelain/60">
                                        {u.bedrooms ?? ''}{u.floor != null ? ` · Floor ${u.floor}` : ''}
                                    </p>
                                    {u.asking_rent_kobo != null && (
                                        <p className="font-display text-xl text-cp-gold-soft">
                                            <AmountText kobo={u.asking_rent_kobo} /> <span className="text-xs text-cp-porcelain/60">/ {u.asking_period ?? 'year'}</span>
                                        </p>
                                    )}
                                </GlassPanel>
                            ))}
                        </div>
                    </section>
                )}

                {tour.virtual_tours.length > 0 && (
                    <section className="space-y-3">
                        <h2 className="font-display text-2xl text-cp-porcelain">Virtual tour</h2>
                        <div className="flex flex-wrap gap-2">
                            {tour.virtual_tours.map((v, i) => (
                                <CasaButton key={i} variant="ghost" href={v.embed_url}>
                                    {v.kind}
                                </CasaButton>
                            ))}
                        </div>
                    </section>
                )}

                <GlassPanel tier={2} className="space-y-4 p-6">
                    <h2 className="font-display text-2xl text-cp-porcelain">Book a viewing</h2>
                    <p className="text-sm text-cp-porcelain/70">
                        Request a tour and a manager confirms a slot. On confirmation you receive a single-use gate pass for your visit.
                    </p>
                    <CasaButton variant="primary" href={`/tour/${tour.estate.slug}/request`}>
                        Request a tour
                    </CasaButton>
                </GlassPanel>
            </main>
        </div>
    );
}
