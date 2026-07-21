import { useCallback, useEffect, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { AmbientField, DesignProvider, EmptyState, GlassPanel, Spinner, StatusChip } from '@/design';
import { createMessagingApi, type ChannelListItem } from './api';

interface SharedProps {
  estate: { id: number; name: string } | null;
  [key: string]: unknown;
}

/**
 * M14 resident channel list (SYNTHESIS 2.4). Official estate/building channels
 * carry the gold marker; unread counts drive the badge. Quiet-by-default: the
 * list is calm, no per-message noise.
 */
export default function Index() {
  const { estate } = usePage<SharedProps>().props;
  const [channels, setChannels] = useState<ChannelListItem[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!estate) return;
    try {
      const api = createMessagingApi(estate.id);
      setChannels(await api.listChannels());
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Could not load channels.');
    }
  }, [estate]);

  useEffect(() => {
    void load();
    // Badge refresh every 30s per CONVENTIONS polling fallback.
    const t = setInterval(() => void load(), 30_000);
    return () => clearInterval(t);
  }, [load]);

  return (
    <DesignProvider>
      <Head title="Community" />
      <AmbientField />
      <main className="relative mx-auto w-full max-w-xl px-4 py-8">
        <h1 className="mb-1 text-2xl font-semibold text-cp-porcelain">Community</h1>
        <p className="mb-6 text-sm text-cp-porcelain/50">Your estate channels</p>

        {!estate && <EmptyState title="Select an estate" description="Choose an estate to see its community channels." />}
        {estate && error && <EmptyState title="Something went wrong" description={error} />}
        {estate && !error && !channels && (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        )}

        {channels && channels.length === 0 && (
          <EmptyState title="No channels yet" description="You will see channels here once you are added to one." />
        )}

        <ul className="space-y-2">
          {channels?.map((c) => (
            <li key={c.id}>
              <Link href={`/messaging/channels/${c.id}`} className="block">
                <GlassPanel className="flex items-center justify-between px-4 py-3 transition hover:bg-white/5">
                  <div className="min-w-0">
                    <div className="flex items-center gap-2">
                      <span className="truncate font-medium text-cp-porcelain">{c.name}</span>
                      {c.official && <StatusChip tone="info" label="Official" size="sm" />}
                      {c.muted_until && <span className="text-xs text-cp-porcelain/40">muted</span>}
                    </div>
                    <p className="mt-0.5 truncate text-xs text-cp-porcelain/40">
                      {c.last_message_at ? new Date(c.last_message_at).toLocaleString() : 'No messages yet'}
                    </p>
                  </div>
                  {c.unread > 0 && (
                    <span className="ml-3 inline-flex min-w-6 items-center justify-center rounded-full bg-cp-jade/20 px-2 py-0.5 text-xs font-semibold text-cp-jade">
                      {c.unread}
                    </span>
                  )}
                </GlassPanel>
              </Link>
            </li>
          ))}
        </ul>
      </main>
    </DesignProvider>
  );
}
