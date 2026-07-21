import { useCallback, useEffect, useState } from 'react';
import { ResidentShell } from '@/Layouts';
import { CasaButton, EmptyState, Field, QrCard, SegmentedControl, Spinner, StatusChip } from '@/design';

/*
 * Resident access codes (M2). Time-boxed 6-digit plus QR codes for visitors. A new
 * code is shown once (code and QR); the list carries metadata only.
 */

interface Code {
  id: number;
  type: string;
  purpose: string;
  status: string;
  window: { starts_at: string | null; ends_at: string | null };
  uses: number;
  max_uses: number | null;
  unit: { label: string } | null;
}

interface Minted extends Code {
  code: string;
  qr_token: string;
}

export default function AccessCodes({ codes: initial, estateId, unitId }: { codes?: Code[]; estateId?: number; unitId?: number }) {
  const [codes, setCodes] = useState<Code[]>(initial ?? []);
  const [loading, setLoading] = useState(!initial);
  const [error, setError] = useState(false);
  const [creating, setCreating] = useState(false);
  const [type, setType] = useState('single');
  const [minted, setMinted] = useState<Minted | null>(null);

  const headers = (): HeadersInit => ({
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(estateId ? { 'X-Estate-Id': String(estateId) } : {}),
  });

  const load = useCallback(async () => {
    setLoading(true);
    setError(false);
    try {
      const res = await fetch('/api/v1/access-codes', { credentials: 'same-origin', headers: headers() });
      if (!res.ok) throw new Error('failed');
      setCodes((await res.json()).data ?? []);
    } catch {
      setError(true);
    } finally {
      setLoading(false);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [estateId]);

  useEffect(() => {
    if (!initial) load();
  }, [initial, load]);

  const create = async () => {
    setCreating(true);
    const res = await fetch('/api/v1/access-codes', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { ...headers(), 'Idempotency-Key': crypto.randomUUID() },
      body: JSON.stringify({ type, purpose: 'visitor', unit_id: unitId ?? null }),
    });
    const body = await res.json().catch(() => null);
    if (res.ok && body?.data) {
      setMinted(body.data);
      load();
    }
    setCreating(false);
  };

  return (
    <ResidentShell title="Access codes">
      <div className="mx-auto max-w-2xl space-y-6 p-6">
        <header className="flex items-end justify-between">
          <div>
            <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Access</p>
            <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Visitor codes</h1>
          </div>
        </header>

        <div className="rounded-2xl border border-white/10 p-5">
          <p className="mb-3 text-sm text-cp-porcelain/70">Create a new visitor code</p>
          <SegmentedControl
            options={[
              { value: 'single', label: 'Single' },
              { value: 'multi', label: 'Multi' },
              { value: 'recurring', label: 'Recurring' },
            ]}
            value={type}
            onChange={setType}
          />
          <div className="mt-4">
            <CasaButton variant="primary" loading={creating} onClick={create}>Generate code</CasaButton>
          </div>
        </div>

        {minted && (
          <div className="flex flex-col items-center gap-3 rounded-2xl border border-cp-jade/30 p-6">
            <p className="text-sm uppercase tracking-wider text-cp-jade">New code (shown once)</p>
            <p className="font-mono text-4xl tracking-[0.3em] text-cp-porcelain">{minted.code}</p>
            <QrCard value={minted.qr_token} label="Gate QR" caption="The visitor shows this at the gate." />
          </div>
        )}

        {loading && <Spinner label="Loading codes" />}
        {!loading && error && (
          <EmptyState title="Could not load your codes" description="Check your connection and try again."
            action={<CasaButton variant="primary" onClick={load}>Retry</CasaButton>} />
        )}
        {!loading && !error && codes.length === 0 && (
          <EmptyState title="No access codes yet" description="Generate a code above to invite a visitor." />
        )}

        {!loading && !error && codes.length > 0 && (
          <ul className="space-y-2">
            {codes.map((c) => (
              <li key={c.id} className="flex items-center justify-between rounded-xl border border-white/10 px-4 py-3">
                <div>
                  <p className="capitalize text-cp-porcelain">{c.type} · {c.purpose}</p>
                  <p className="text-xs text-cp-porcelain/50">
                    {c.unit?.label ? `Unit ${c.unit.label} · ` : ''}Uses {c.uses}{c.max_uses ? ` / ${c.max_uses}` : ''}
                  </p>
                </div>
                <StatusChip
                  label={c.status}
                  tone={c.status === 'active' ? 'positive' : c.status === 'revoked' ? 'critical' : 'neutral'}
                />
              </li>
            ))}
          </ul>
        )}
      </div>
    </ResidentShell>
  );
}
