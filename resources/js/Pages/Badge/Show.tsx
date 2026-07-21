import { useCallback, useEffect, useState } from 'react';
import { ResidentShell } from '@/Layouts';
import { BadgeCard, CasaButton, EmptyState, QrCard, Spinner, ShieldIcon } from '@/design';

/*
 * Resident badge (M3). Photo-forward BadgeCard with the one-shot gold sweep and
 * the slow liveness loop (the anti-screenshot cue). The offline caching contract
 * (badge.md 5): once the freshness stamp lapses the badge is shown STALE with an
 * amber "last valid as of" stamp and the liveness loop is suppressed.
 */

interface BadgeData {
  badge_id: number;
  name: string;
  first_name: string;
  photo_url: string | null;
  role: string;
  unit: { label: string } | null;
  estate: { name: string } | null;
  status: string;
  token: string;
  verify_url: string;
  freshness: { generated_at: string; ttl_seconds: number };
  display: { liveness: boolean };
}

export default function BadgeShow({ badge: initial }: { badge?: BadgeData }) {
  const [badge, setBadge] = useState<BadgeData | null>(initial ?? null);
  const [loading, setLoading] = useState(!initial);
  const [error, setError] = useState(false);
  const [fetchedAt, setFetchedAt] = useState<number>(Date.now());

  const load = useCallback(async () => {
    setLoading(true);
    setError(false);
    try {
      const res = await fetch('/api/v1/me/badge', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error('failed');
      const body = await res.json();
      setBadge(body.data);
      setFetchedAt(Date.now());
    } catch {
      setError(true);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (!initial) load();
  }, [initial, load]);

  const isStale = badge ? Date.now() > fetchedAt + badge.freshness.ttl_seconds * 1000 : false;
  const lastValidAt = badge ? new Date(badge.freshness.generated_at).toLocaleString() : undefined;
  const status = badge?.status === 'ACTIVE' ? 'active' : 'revoked';

  return (
    <ResidentShell title="My badge">
      <div className="mx-auto flex max-w-md flex-col items-center gap-6 p-6">
        {loading && <Spinner label="Loading badge" />}

        {!loading && error && (
          <EmptyState
            title="Could not load your badge"
            description="Check your connection and try again."
            action={<CasaButton variant="primary" onClick={load}>Retry</CasaButton>}
          />
        )}

        {!loading && !error && !badge && (
          <EmptyState title="No active badge" description="A badge is issued when you have an active occupancy." />
        )}

        {!loading && !error && badge && (
          <>
            <BadgeCard
              name={badge.name}
              unit={badge.unit?.label ?? ''}
              role={badge.role}
              estate={badge.estate?.name ?? ''}
              status={status}
              photoUrl={badge.photo_url ?? undefined}
              liveness={badge.display.liveness}
              offline={isStale}
              lastValidAt={isStale ? lastValidAt : undefined}
              seal={<ShieldIcon size={18} />}
            />

            <QrCard value={badge.verify_url} label="Scan to verify" caption="Guards scan this to confirm your badge is live." />

            <CasaButton variant="ghost" onClick={load} fullWidth>Refresh</CasaButton>
          </>
        )}
      </div>
    </ResidentShell>
  );
}
