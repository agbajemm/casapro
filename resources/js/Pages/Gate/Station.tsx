import { useState } from 'react';
import { GateShell } from '@/Layouts';
import {
  CasaButton,
  Field,
  StatusChip,
  AlertIcon,
  CarIcon,
  CheckIcon,
  KeyIcon,
  ShieldIcon,
  UserIcon,
  XIcon,
} from '@/design';

/*
 * Gate Station (M2, SYNTHESIS 2.4). Opaque gate theme via GateShell, four
 * verb-labeled home tiles, jade/coral full-area verdict floods (color plus icon
 * plus word, never color alone), and offline as a designed amber last-synced
 * state. Vision assists (plate) never open a barrier: the guard confirms.
 */

type View = 'home' | 'verify' | 'walkin' | 'plate' | 'panic';

interface Props {
  estateId?: number;
  offline?: { lastSynced: string };
}

interface Verdict {
  verdict: 'allow' | 'deny';
  reason?: string;
  purpose?: string | null;
  entry_grant?: boolean;
  visitor?: { name?: string } | null;
  unit?: { label?: string } | null;
  host?: { name?: string } | null;
  window?: { valid_until?: string | null } | null;
  uses_remaining?: number | null;
  flag?: { level: string; note: string } | null;
}

interface PlateMatch {
  match: 'resident_vehicle' | 'known_visitor' | 'unknown' | 'watchlist';
  vehicle?: { plate?: string; make?: string; model?: string; colour?: string } | null;
  unit?: { label?: string } | null;
  owner?: { name?: string } | null;
  watchlist?: { note?: string } | null;
}

export default function GateStation({ estateId, offline }: Props) {
  const [view, setView] = useState<View>('home');

  const headers = (): HeadersInit => ({
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(estateId ? { 'X-Estate-Id': String(estateId) } : {}),
  });

  const post = async (path: string, body: unknown) => {
    const res = await fetch(`/api/v1${path}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers(),
      body: JSON.stringify(body),
    });
    return { ok: res.ok, status: res.status, json: await res.json().catch(() => null) };
  };

  const tiles = [
    { label: 'Verify', icon: <KeyIcon size={32} />, tone: 'neutral' as const, onSelect: () => setView('verify') },
    { label: 'Walk-in', icon: <UserIcon size={32} />, tone: 'neutral' as const, onSelect: () => setView('walkin') },
    { label: 'Plate', icon: <CarIcon size={32} />, tone: 'neutral' as const, onSelect: () => setView('plate') },
    { label: 'Panic', icon: <AlertIcon size={32} />, tone: 'critical' as const, onSelect: () => setView('panic') },
  ];

  if (view === 'home') {
    return <GateShell title="Gate station" offline={offline} tiles={tiles} />;
  }

  return (
    <GateShell title="Gate station" offline={offline}>
      <button type="button" onClick={() => setView('home')} className="mb-6 inline-flex items-center gap-2 text-lg font-bold text-cp-porcelain/80">
        <XIcon size={20} /> Home
      </button>
      {view === 'verify' && <VerifyView post={post} offline={!!offline} />}
      {view === 'walkin' && <WalkInView post={post} />}
      {view === 'plate' && <PlateView post={post} />}
      {view === 'panic' && <PanicView post={post} />}
    </GateShell>
  );
}

function VerifyView({ post, offline }: { post: (p: string, b: unknown) => Promise<{ ok: boolean; json: { data?: Verdict } | null }>; offline: boolean }) {
  const [input, setInput] = useState('');
  const [busy, setBusy] = useState(false);
  const [verdict, setVerdict] = useState<Verdict | null>(null);

  const submit = async () => {
    setBusy(true);
    const res = await post('/gate/verify', { input, gate: 'gate-1' });
    setVerdict(res.json?.data ?? null);
    setBusy(false);
  };

  const reset = () => {
    setVerdict(null);
    setInput('');
  };

  if (verdict) {
    const allow = verdict.verdict === 'allow';

    // A valid delivery code is arrival-log-only, never an entry grant
    // (SECURITY.md 17 control 2). Show a distinct "log arrival" panel, not the
    // entry verdict flood; entry resolves to resident approval or standing policy.
    if (allow && verdict.entry_grant === false) {
      return (
        <div className="rounded-2xl bg-cp-canopy p-8 text-center text-cp-porcelain">
          <div className="mx-auto mb-4 grid h-24 w-24 place-items-center rounded-full bg-cp-gold/20">
            <CarIcon size={56} />
          </div>
          <p className="text-5xl font-black tracking-tight text-cp-gold-soft">DELIVERY</p>
          <p className="mt-2 text-xl font-semibold">Valid code. Log arrival and notify the resident.</p>
          {verdict.unit?.label && <p className="mt-4 text-2xl font-bold">Unit {verdict.unit.label}</p>}
          <p className="mt-4 rounded-lg bg-cp-amber/15 px-4 py-2 text-sm text-cp-amber">
            This is not an entry grant. Entry needs the resident's approval or their standing drop policy.
          </p>
          <div className="mt-8 flex flex-col gap-3">
            <CasaButton variant="primary" size="gate" onClick={reset}>Delivery: log arrival</CasaButton>
            <CasaButton variant="ghost" size="gate" onClick={reset}>Next visitor</CasaButton>
          </div>
        </div>
      );
    }

    return (
      <div className={`rounded-2xl p-8 text-center ${allow ? 'bg-cp-jade text-cp-ink' : 'bg-cp-coral text-cp-porcelain'}`}>
        <div className="mx-auto mb-4 grid h-24 w-24 place-items-center rounded-full bg-black/15">
          {allow ? <CheckIcon size={56} /> : <XIcon size={56} />}
        </div>
        <p className="text-5xl font-black tracking-tight">{allow ? 'ALLOW' : 'DENY'}</p>
        <p className="mt-2 text-xl font-semibold">{verdict.reason}</p>
        {allow && verdict.visitor?.name && <p className="mt-4 text-2xl font-bold">{verdict.visitor.name}</p>}
        {allow && verdict.unit?.label && <p className="text-lg">Unit {verdict.unit.label}</p>}
        {allow && verdict.host?.name && <p className="text-lg">Host: {verdict.host.name}</p>}
        {allow && verdict.uses_remaining != null && <p className="mt-1 text-sm">Uses remaining: {verdict.uses_remaining}</p>}

        {verdict.flag && (
          <div className="mx-auto mt-6 max-w-md rounded-xl bg-cp-amber px-4 py-3 text-left text-cp-ink">
            <p className="font-bold">Screening flag ({verdict.flag.level}). Apply due process.</p>
            <p className="mt-1 text-sm">{verdict.flag.note}</p>
          </div>
        )}

        <div className="mt-8">
          <CasaButton variant="ghost" size="gate" onClick={reset}>Next visitor</CasaButton>
        </div>
      </div>
    );
  }

  return (
    <div className="max-w-xl space-y-6">
      <h2 className="text-2xl font-bold text-cp-porcelain">Verify a code</h2>
      <Field label="6-digit code or scanned QR" name="input" value={input} onChange={setInput} autoComplete="off" />
      {offline ? (
        <div className="rounded-xl bg-cp-amber/20 p-4 text-cp-amber">
          Offline. The station will verify this code once the connection is restored.
        </div>
      ) : (
        <CasaButton variant="primary" size="gate" fullWidth loading={busy} onClick={submit} disabled={input.length < 6}>
          Verify
        </CasaButton>
      )}
    </div>
  );
}

function WalkInView({ post }: { post: (p: string, b: unknown) => Promise<{ ok: boolean; json: { data?: { log_id?: number } } | null }> }) {
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [unitId, setUnitId] = useState('');
  const [reason, setReason] = useState('');
  const [busy, setBusy] = useState(false);
  const [logId, setLogId] = useState<number | null>(null);

  const submit = async () => {
    setBusy(true);
    const res = await post('/gate/walk-ins', {
      name,
      phone: phone || null,
      unit_id: unitId ? Number(unitId) : null,
      reason: reason || null,
    });
    setLogId(res.json?.data?.log_id ?? null);
    setBusy(false);
  };

  if (logId) {
    return (
      <div className="max-w-xl rounded-2xl bg-cp-jade p-8 text-center text-cp-ink">
        <div className="mx-auto mb-4 grid h-20 w-20 place-items-center rounded-full bg-black/15"><CheckIcon size={44} /></div>
        <p className="text-3xl font-black">Logged</p>
        <p className="mt-2 text-lg">Walk-in entry {logId} recorded.</p>
        <div className="mt-6"><CasaButton variant="ghost" size="gate" onClick={() => setLogId(null)}>Log another</CasaButton></div>
      </div>
    );
  }

  return (
    <div className="max-w-xl space-y-5">
      <h2 className="text-2xl font-bold text-cp-porcelain">Log a walk-in</h2>
      <Field label="Visitor name" name="name" value={name} onChange={setName} required />
      <Field label="Phone" name="phone" value={phone} onChange={setPhone} />
      <Field label="Unit id" name="unit" value={unitId} onChange={setUnitId} />
      <Field label="Reason" name="reason" value={reason} onChange={setReason} />
      <CasaButton variant="primary" size="gate" fullWidth loading={busy} onClick={submit} disabled={!name}>Log walk-in</CasaButton>
    </div>
  );
}

function PlateView({ post }: { post: (p: string, b: unknown) => Promise<{ ok: boolean; json: { data?: PlateMatch } | null }> }) {
  const [plate, setPlate] = useState('');
  const [busy, setBusy] = useState(false);
  const [match, setMatch] = useState<PlateMatch | null>(null);

  const submit = async () => {
    setBusy(true);
    const res = await post('/gate/plate-lookup', { plate });
    setMatch(res.json?.data ?? null);
    setBusy(false);
  };

  const tone = match?.match === 'resident_vehicle' ? 'positive' : match?.match === 'watchlist' ? 'critical' : 'neutral';
  const label = match ? match.match.replace('_', ' ') : '';

  return (
    <div className="max-w-xl space-y-5">
      <h2 className="text-2xl font-bold text-cp-porcelain">Plate lookup</h2>
      <Field label="Plate" name="plate" value={plate} onChange={setPlate} icon={<CarIcon size={18} />} />
      <CasaButton variant="primary" size="gate" fullWidth loading={busy} onClick={submit} disabled={!plate}>Look up</CasaButton>
      {match && (
        <div className="rounded-2xl bg-cp-canopy p-6 text-cp-porcelain">
          <StatusChip label={label} tone={tone} solid />
          {match.vehicle && <p className="mt-3 text-lg">{match.vehicle.colour} {match.vehicle.make} {match.vehicle.model} ({match.vehicle.plate})</p>}
          {match.unit?.label && <p>Unit {match.unit.label}</p>}
          {match.owner?.name && <p>Owner: {match.owner.name}</p>}
          {match.watchlist?.note && <p className="mt-2 rounded-lg bg-cp-amber px-3 py-2 text-cp-ink">{match.watchlist.note}</p>}
        </div>
      )}
      <p className="text-sm text-cp-porcelain/60">
        Vision assist prefills the plate. The guard confirms; the system never opens a barrier on vision alone.
      </p>
    </div>
  );
}

function PanicView({ post }: { post: (p: string, b: unknown) => Promise<{ ok: boolean; json: { data?: { sos_id?: number } } | null }> }) {
  const [note, setNote] = useState('');
  const [busy, setBusy] = useState(false);
  const [raised, setRaised] = useState(false);

  const submit = async () => {
    setBusy(true);
    await post('/sos', { kind: 'panic', note: note || null });
    setRaised(true);
    setBusy(false);
  };

  if (raised) {
    return (
      <div className="max-w-xl rounded-2xl bg-cp-coral p-8 text-center text-cp-porcelain">
        <div className="mx-auto mb-4 grid h-20 w-20 place-items-center rounded-full bg-black/20"><ShieldIcon size={44} /></div>
        <p className="text-3xl font-black">SOS RAISED</p>
        <p className="mt-2 text-lg">Security has been alerted.</p>
      </div>
    );
  }

  return (
    <div className="max-w-xl space-y-5">
      <h2 className="text-2xl font-bold text-cp-porcelain">Raise an SOS</h2>
      <Field label="Note (optional)" name="note" value={note} onChange={setNote} multiline />
      <CasaButton variant="destructive" size="gate" fullWidth loading={busy} onClick={submit}>Raise panic alarm</CasaButton>
    </div>
  );
}
