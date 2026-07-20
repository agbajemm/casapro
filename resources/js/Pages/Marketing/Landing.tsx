import { Head } from '@inertiajs/react';

/**
 * Placeholder landing page. B7 (design-lead) replaces this in Phase 3 with the
 * full marketing site per the PLAYBOOK Section 8 brief. It exists now so the
 * app boots to a designed surface and the Playwright smoke spec has a target.
 */
export default function Landing() {
    return (
        <>
            <Head title="Your estate, expertly run" />
            <main className="cp-ambient flex min-h-screen items-center justify-center p-6">
                <section className="cp-glass max-w-xl p-10 text-center">
                    <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">
                        CasaPro OS
                    </p>
                    <h1 className="font-display mt-4 text-4xl text-cp-porcelain">
                        Your estate, expertly run.
                    </h1>
                    <p className="mt-4 text-sm leading-relaxed text-cp-porcelain/70">
                        The automation-first, AI-operated operating system for premium
                        estates. Platform bootstrap is complete; the full experience is
                        being assembled.
                    </p>
                    <p className="mt-8 inline-block rounded-full border border-cp-gold/40 px-4 py-1.5 text-xs text-cp-gold-soft">
                        Phase 0: platform online
                    </p>
                </section>
            </main>
        </>
    );
}
