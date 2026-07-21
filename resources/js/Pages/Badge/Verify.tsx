import { Head } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { DesignProvider, StatusChip, ShieldIcon, UserIcon, XIcon, useAppReducedMotion, badgeLiveness } from '@/design';

/*
 * Public badge verification page for /v/{token} (M3, badge.md 3.3). Rendered by
 * the server with only the public subset (first name, estate, seal, photo). The
 * ACTIVE verdict is color-flooded (color plus icon plus word) and runs the slow
 * liveness shimmer as the anti-screenshot trust cue. INVALID reads clearly as not
 * active. No authenticated data, first name only.
 */

interface BadgePublic {
  status: 'ACTIVE' | 'INVALID';
  first_name?: string;
  photo_url?: string | null;
  estate?: string;
  verified_at?: string;
}

export default function BadgeVerify({ badge }: { badge?: BadgePublic }) {
  const data = badge ?? { status: 'INVALID' as const };
  const reduced = useAppReducedMotion();
  const active = data.status === 'ACTIVE';

  return (
    <DesignProvider defaultTheme="gate">
      <Head title="Badge verification" />
      <div className="grid min-h-screen place-items-center bg-cp-abyss p-6">
        <div className={`w-full max-w-sm rounded-3xl p-8 text-center ${active ? 'bg-cp-jade text-cp-ink' : 'bg-cp-coral text-cp-porcelain'}`}>
          <div className="relative mx-auto h-32 w-32 overflow-hidden rounded-2xl border border-black/20 bg-black/10">
            {active && data.photo_url ? (
              <img src={data.photo_url} alt="Badge holder" className="h-full w-full object-cover" />
            ) : (
              <div className="grid h-full w-full place-items-center opacity-60">
                {active ? <UserIcon size={56} /> : <XIcon size={56} />}
              </div>
            )}
            {active && !reduced && (
              <motion.span
                variants={badgeLiveness}
                animate="animate"
                className="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-white/40 to-transparent"
                aria-hidden="true"
              />
            )}
          </div>

          <div className="mt-6 flex items-center justify-center gap-2">
            <StatusChip label={active ? 'ACTIVE' : 'NOT ACTIVE'} tone={active ? 'positive' : 'critical'} solid />
          </div>

          {active ? (
            <>
              <p className="mt-4 text-3xl font-black">{data.first_name}</p>
              <p className="mt-1 text-sm font-semibold uppercase tracking-wider">{data.estate}</p>
              <div className="mt-6 inline-flex items-center gap-2 rounded-full bg-black/15 px-4 py-1.5 text-sm font-bold">
                <ShieldIcon size={16} /> Verified badge
              </div>
            </>
          ) : (
            <p className="mt-4 text-lg font-semibold">This badge is not valid. It may be expired or revoked.</p>
          )}
        </div>
      </div>
    </DesignProvider>
  );
}
