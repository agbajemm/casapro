import { useCallback, useEffect, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { AmbientField, CasaButton, DesignProvider, EmptyState, GlassPanel, Spinner, StatusChip } from '@/design';
import { createMessagingApi, type ReportItem } from './api';

interface SharedProps {
  estate: { id: number; name: string } | null;
  [key: string]: unknown;
}

/**
 * M14 console moderation variant. The report queue with the degradable AI triage
 * hint (category/severity when CasaPro Intelligence is on, otherwise a plain
 * human-review row). Managers resolve reports; hard-delete/pin/slow-mode live on
 * the message and channel endpoints.
 */
export default function Moderation() {
  const { estate } = usePage<SharedProps>().props;
  const [reports, setReports] = useState<ReportItem[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    if (!estate) return;
    try {
      const api = createMessagingApi(estate.id);
      setReports(await api.listReports('open'));
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Could not load the queue.');
    }
  }, [estate]);

  useEffect(() => {
    void load();
  }, [load]);

  const resolve = useCallback(
    async (id: number, status: 'actioned' | 'dismissed') => {
      if (!estate) return;
      await createMessagingApi(estate.id).resolveReport(id, status);
      void load();
    },
    [estate, load],
  );

  return (
    <DesignProvider>
      <Head title="Moderation" />
      <AmbientField />
      <main className="relative mx-auto w-full max-w-3xl px-4 py-8">
        <h1 className="mb-1 text-2xl font-semibold text-cp-porcelain">Moderation queue</h1>
        <p className="mb-6 text-sm text-cp-porcelain/50">Reported messages awaiting review</p>

        {!estate && <EmptyState title="Select an estate" description="Choose an estate to moderate its channels." />}
        {estate && error && <EmptyState title="Something went wrong" description={error} />}
        {estate && !error && !reports && (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        )}
        {reports && reports.length === 0 && (
          <EmptyState title="Queue is clear" description="No open reports right now." />
        )}

        <ul className="space-y-3">
          {reports?.map((r) => (
            <li key={r.id}>
              <GlassPanel className="px-4 py-3">
                <div className="flex items-start justify-between gap-4">
                  <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                      <span className="font-medium text-cp-porcelain">Message #{r.message_id}</span>
                      <StatusChip tone="pending" label={r.status} size="sm" />
                      {r.ai_triage?.category && (
                        <StatusChip tone="info" label={`${r.ai_triage.category}${r.ai_triage.severity ? ` / ${r.ai_triage.severity}` : ''}`} size="sm" />
                      )}
                    </div>
                    <p className="mt-1 text-sm text-cp-porcelain/70">Reason: {r.reason}</p>
                    <p className="mt-0.5 text-xs text-cp-porcelain/40">
                      Reported by user #{r.reporter_id}
                      {r.created_at ? ` · ${new Date(r.created_at).toLocaleString()}` : ''}
                    </p>
                  </div>
                  <div className="flex shrink-0 flex-col gap-2">
                    <CasaButton size="sm" variant="destructive" onClick={() => resolve(r.id, 'actioned')}>
                      Action
                    </CasaButton>
                    <CasaButton size="sm" variant="ghost" onClick={() => resolve(r.id, 'dismissed')}>
                      Dismiss
                    </CasaButton>
                  </div>
                </div>
              </GlassPanel>
            </li>
          ))}
        </ul>
      </main>
    </DesignProvider>
  );
}
