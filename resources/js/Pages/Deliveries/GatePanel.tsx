import { useCallback, useEffect, useState } from 'react';
import { CasaButton, Field, GateDeliveryCard, Spinner, type DeliveryStatus } from '@/design';

/*
 * Gate Station delivery panel (M15). Self-contained component mounted into the
 * B3-owned Gate shell (REQUESTS filed): the opaque gate surface, big-tap cards,
 * perishable/food sorted to the top. The walk-up unit picker returns labels ONLY
 * (non-enumeration invariant). No card action grants entry: arrival pings the
 * resident, entry stays a resident decision.
 */

interface GateDelivery {
  id: number;
  status: string;
  kind: string;
  vendor: string | null;
  courier_name: string | null;
  unit: { id: number; label: string } | null;
  perishable: boolean;
  custody_location: string | null;
}

interface UnitOption {
  id: number;
  label: string;
}

const CARD_STATUS: Record<string, DeliveryStatus> = {
  expected: 'expected',
  arrived: 'arrived',
  in_custody: 'custody',
  out_for_handover: 'custody',
  collected: 'collected',
};

export default function GateDeliveryPanel({ estateId }: { estateId?: number }) {
  const [deliveries, setDeliveries] = useState<GateDelivery[]>([]);
  const [loading, setLoading] = useState(true);
  const [walkUp, setWalkUp] = useState(false);
  const [search, setSearch] = useState('');
  const [units, setUnits] = useState<UnitOption[]>([]);
  const [chosenUnit, setChosenUnit] = useState<UnitOption | null>(null);
  const [vendor, setVendor] = useState('');

  const headers = (extra: Record<string, string> = {}): HeadersInit => ({
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(estateId ? { 'X-Estate-Id': String(estateId) } : {}),
    ...extra,
  });

  const load = useCallback(async () => {
    try {
      const res = await fetch('/api/v1/gate/deliveries', { credentials: 'same-origin', headers: headers() });
      if (res.ok) setDeliveries((await res.json()).data ?? []);
    } finally {
      setLoading(false);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [estateId]);

  useEffect(() => {
    load();
    const t = setInterval(load, 8000); // 8s gate board poll when realtime is off
    return () => clearInterval(t);
  }, [load]);

  const findUnits = async (q: string) => {
    setSearch(q);
    if (q.length < 1) return setUnits([]);
    const res = await fetch(`/api/v1/gate/deliveries/units?search=${encodeURIComponent(q)}`, {
      credentials: 'same-origin',
      headers: headers(),
    });
    if (res.ok) setUnits((await res.json()).data ?? []);
  };

  const logWalkUp = async () => {
    if (!chosenUnit) return;
    await fetch('/api/v1/gate/deliveries', {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers(),
      body: JSON.stringify({ unit_id: chosenUnit.id, vendor }),
    });
    setWalkUp(false);
    setChosenUnit(null);
    setVendor('');
    setSearch('');
    load();
  };

  const transition = async (id: number, action: 'arrive' | 'custody', body: Record<string, unknown> = {}) => {
    await fetch(`/api/v1/gate/deliveries/${id}/${action}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers({ 'Idempotency-Key': crypto.randomUUID() }),
      body: JSON.stringify(body),
    });
    load();
  };

  if (loading) return <Spinner label="Loading gate board" />;

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <h2 className="text-2xl font-bold text-cp-porcelain">Deliveries at the gate</h2>
        <CasaButton size="gate" variant="primary" onClick={() => setWalkUp((v) => !v)}>
          New delivery
        </CasaButton>
      </div>

      {walkUp && (
        <div className="cp-gate-surface p-6">
          <Field label="Find unit" value={search} onChange={(e) => findUnits(e.target.value)} placeholder="Search by unit label" />
          {units.length > 0 && !chosenUnit && (
            <ul className="mt-2 space-y-1">
              {units.map((u) => (
                <li key={u.id}>
                  <button className="w-full rounded-lg bg-white/5 px-4 py-3 text-left text-xl text-cp-porcelain" onClick={() => setChosenUnit(u)}>
                    {u.label}
                  </button>
                </li>
              ))}
            </ul>
          )}
          {chosenUnit && (
            <div className="mt-3 space-y-3">
              <p className="text-xl text-cp-porcelain">Unit {chosenUnit.label}</p>
              <Field label="Vendor" value={vendor} onChange={(e) => setVendor(e.target.value)} placeholder="GIG, Jumia, Chowdeck" />
              <CasaButton size="gate" variant="positive" fullWidth onClick={logWalkUp}>
                Log arrival and ping unit
              </CasaButton>
            </div>
          )}
        </div>
      )}

      {deliveries.map((d) => (
        <GateDeliveryCard
          key={d.id}
          unit={d.unit?.label ?? '—'}
          vendor={d.vendor ?? undefined}
          courierName={d.courier_name ?? undefined}
          status={CARD_STATUS[d.status] ?? 'arrived'}
          priority={d.perishable}
          onArrive={d.status === 'expected' ? () => transition(d.id, 'arrive') : undefined}
          onCustody={d.status === 'arrived' ? () => transition(d.id, 'custody', { custody_location: 'Gate shelf' }) : undefined}
        />
      ))}
      {deliveries.length === 0 && <p className="text-lg text-cp-porcelain/60">No deliveries waiting.</p>}
    </div>
  );
}
