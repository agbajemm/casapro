import { useCallback, useEffect, useState } from 'react';
import { ResidentShell } from '@/Layouts';
import {
  CasaButton,
  DeliveryStatusTracker,
  EmptyState,
  Field,
  QrCard,
  SegmentedControl,
  Spinner,
  StatusChip,
  type DeliveryStatus,
} from '@/design';

/*
 * Resident deliveries (M15). Expect a delivery (mints a purpose:delivery code to
 * forward to the courier), watch live status on the DeliveryStatusTracker, and
 * hold/release. Entry is never automatic: release sets intent, the gate still runs
 * the badge check at handover.
 */

interface Unit {
  id: number;
  label: string;
}

interface AccessCode {
  code: string;
  qr_token: string;
}

interface Delivery {
  id: number;
  status: string;
  kind: string;
  vendor: string | null;
  perishable: boolean;
  unit: Unit | null;
  custody_location: string | null;
  access_code?: AccessCode;
}

interface SavedVendor {
  id: number;
  label: string;
  default_preference: string;
}

const TRACKER_STATUS: Record<string, DeliveryStatus> = {
  expected: 'expected',
  arrived: 'arrived',
  in_custody: 'custody',
  out_for_handover: 'custody',
  collected: 'collected',
};

export default function ResidentDeliveries({ estateId, unitId }: { estateId?: number; unitId?: number }) {
  const [deliveries, setDeliveries] = useState<Delivery[]>([]);
  const [vendors, setVendors] = useState<SavedVendor[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(false);
  const [creating, setCreating] = useState(false);
  const [vendor, setVendor] = useState('');
  const [preference, setPreference] = useState('call_me');
  const [minted, setMinted] = useState<AccessCode | null>(null);

  const headers = (extra: Record<string, string> = {}): HeadersInit => ({
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(estateId ? { 'X-Estate-Id': String(estateId) } : {}),
    ...extra,
  });

  const load = useCallback(async () => {
    setLoading(true);
    setError(false);
    try {
      const [d, v] = await Promise.all([
        fetch('/api/v1/deliveries', { credentials: 'same-origin', headers: headers() }),
        fetch('/api/v1/me/saved-vendors', { credentials: 'same-origin', headers: headers() }),
      ]);
      if (!d.ok) throw new Error('failed');
      setDeliveries((await d.json()).data ?? []);
      setVendors(v.ok ? (await v.json()).data ?? [] : []);
    } catch {
      setError(true);
    } finally {
      setLoading(false);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [estateId]);

  useEffect(() => {
    load();
    const t = setInterval(load, 30000); // 30s poll when realtime is off
    return () => clearInterval(t);
  }, [load]);

  const expectDelivery = async () => {
    setCreating(true);
    const res = await fetch('/api/v1/deliveries', {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers({ 'Idempotency-Key': crypto.randomUUID() }),
      body: JSON.stringify({ unit_id: unitId ?? null, vendor, drop_preference: preference }),
    });
    const body = await res.json().catch(() => null);
    if (res.ok && body?.data?.access_code) {
      setMinted(body.data.access_code);
      setVendor('');
      load();
    }
    setCreating(false);
  };

  const act = async (id: number, action: 'hold' | 'release', extra: Record<string, unknown> = {}) => {
    await fetch(`/api/v1/deliveries/${id}/${action}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers(),
      body: JSON.stringify(extra),
    });
    load();
  };

  return (
    <ResidentShell title="Deliveries">
      <div className="mx-auto max-w-2xl space-y-6 p-6">
        <header>
          <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Deliveries</p>
          <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Your deliveries</h1>
        </header>

        <div className="rounded-2xl border border-white/10 p-5">
          <p className="mb-3 text-sm text-cp-porcelain/70">Expect a delivery</p>
          <Field label="Vendor or courier" value={vendor} onChange={(e) => setVendor(e.target.value)} placeholder="Chowdeck, GIG, dispatch rider" />
          <div className="mt-3">
            <SegmentedControl
              options={[
                { value: 'leave_at_gate', label: 'Leave at gate' },
                { value: 'call_me', label: 'Call me' },
                { value: 'hand_to_staff', label: 'Hand to staff' },
              ]}
              value={preference}
              onChange={setPreference}
            />
          </div>
          <div className="mt-4">
            <CasaButton variant="primary" loading={creating} onClick={expectDelivery}>
              Get delivery code
            </CasaButton>
          </div>
          {minted && (
            <div className="mt-4 flex flex-col items-center gap-3 rounded-2xl border border-cp-jade/30 p-6">
              <p className="text-sm uppercase tracking-wider text-cp-jade">Forward this code to your courier</p>
              <p className="font-mono text-4xl tracking-[0.3em] text-cp-porcelain">{minted.code}</p>
              <QrCard value={minted.qr_token} label="Gate code" caption="The courier shows this at the gate." />
            </div>
          )}
        </div>

        {vendors.length > 0 && (
          <div className="flex flex-wrap gap-2">
            {vendors.map((v) => (
              <StatusChip key={v.id} label={v.label} tone="neutral" />
            ))}
          </div>
        )}

        {loading && <Spinner label="Loading deliveries" />}
        {!loading && error && (
          <EmptyState
            title="Could not load your deliveries"
            description="Check your connection and try again."
            action={<CasaButton variant="primary" onClick={load}>Retry</CasaButton>}
          />
        )}
        {!loading && !error && deliveries.length === 0 && (
          <EmptyState title="No deliveries yet" description="Expect a delivery above to share a gate code." />
        )}

        {!loading && !error &&
          deliveries.map((d) => (
            <div key={d.id} className="space-y-3 rounded-2xl border border-white/10 p-5">
              <div className="flex items-center justify-between">
                <div>
                  <p className="text-cp-porcelain">{d.vendor ?? 'Delivery'}</p>
                  <p className="text-xs text-cp-porcelain/50">{d.unit?.label ? `Unit ${d.unit.label}` : ''}</p>
                </div>
                {d.perishable && <StatusChip label="Food" tone="warning" />}
              </div>
              <DeliveryStatusTracker current={TRACKER_STATUS[d.status] ?? 'expected'} priority={d.perishable} />
              {d.status !== 'collected' && (
                <div className="flex gap-2">
                  <CasaButton variant="ghost" onClick={() => act(d.id, 'hold')}>
                    Hold at gate
                  </CasaButton>
                  <CasaButton variant="ghost" onClick={() => act(d.id, 'release', { resolution: 'let_up' })}>
                    Let them up
                  </CasaButton>
                </div>
              )}
            </div>
          ))}
      </div>
    </ResidentShell>
  );
}
