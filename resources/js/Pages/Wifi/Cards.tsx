import { useCallback, useEffect, useState } from 'react';
import { ResidentShell } from '@/Layouts';
import { CasaButton, EmptyState, Spinner, StatusChip, WifiCard } from '@/design';

/*
 * Connectivity Card (M9, wifi.md 2.3). The base card never carries the plaintext
 * password: it is fetched only through the audited, step-up-gated reveal endpoint,
 * then handed to the WifiCard primitive (whose hold-to-reveal unblurs it locally).
 * Instructions render through the primitive's SanitizedHtml only.
 */

interface Card {
  network_id: number;
  scope: string;
  ssid: string;
  security_type: string;
  has_password: boolean;
  instructions_html: string | null;
  credential_id: number | null;
  expires_at: string | null;
  status: 'active' | 'expired';
  can_reveal: boolean;
}

export default function WifiCards({ cards: initial, estateId }: { cards?: Card[]; estateId?: number }) {
  const [cards, setCards] = useState<Card[]>(initial ?? []);
  const [loading, setLoading] = useState(!initial);
  const [error, setError] = useState(false);
  const [secrets, setSecrets] = useState<Record<number, string>>({});
  const [notices, setNotices] = useState<Record<number, string>>({});

  const load = useCallback(async () => {
    setLoading(true);
    setError(false);
    try {
      const res = await fetch('/api/v1/me/wifi-cards', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error('failed');
      setCards((await res.json()).data ?? []);
    } catch {
      setError(true);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (!initial) load();
  }, [initial, load]);

  const reveal = async (card: Card) => {
    if (!card.credential_id) return;
    const res = await fetch(`/api/v1/wifi-credentials/${card.credential_id}/reveal`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(estateId ? { 'X-Estate-Id': String(estateId) } : {}) },
      body: JSON.stringify({}),
    });
    const body = await res.json().catch(() => null);

    if (res.status === 403 && body?.error?.fields?.step_up) {
      setNotices((n) => ({ ...n, [card.network_id]: 'Step-up authentication is required to reveal this network. Confirm your identity from Security settings, then try again.' }));
      return;
    }
    if (res.status === 409) {
      setNotices((n) => ({ ...n, [card.network_id]: 'This credential has expired.' }));
      return;
    }
    if (res.ok && body?.data?.password) {
      setSecrets((s) => ({ ...s, [card.network_id]: body.data.password }));
      setNotices((n) => ({ ...n, [card.network_id]: '' }));
    }
  };

  return (
    <ResidentShell title="WiFi">
      <div className="mx-auto max-w-2xl space-y-6 p-6">
        <header>
          <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Connectivity</p>
          <h1 className="font-display mt-1 text-3xl text-cp-porcelain">WiFi cards</h1>
        </header>

        {loading && <Spinner label="Loading cards" />}

        {!loading && error && (
          <EmptyState title="Could not load your WiFi cards" description="Check your connection and try again."
            action={<CasaButton variant="primary" onClick={load}>Retry</CasaButton>} />
        )}

        {!loading && !error && cards.length === 0 && (
          <EmptyState title="No WiFi networks yet" description="Networks for your unit and estate appear here once provisioned." />
        )}

        {!loading && !error && cards.map((card) => {
          const expired = card.status === 'expired';
          return (
            <div key={card.network_id} className="space-y-2">
              <div className="flex items-center gap-2">
                <StatusChip label={expired ? 'Expired' : 'Active'} tone={expired ? 'critical' : 'positive'} />
                <span className="text-xs uppercase tracking-wider text-cp-porcelain/50">{card.scope}</span>
              </div>

              <WifiCard
                ssid={card.ssid}
                password={secrets[card.network_id] ?? ''}
                security={card.security_type === 'nopass' ? 'nopass' : 'WPA'}
                instructions={card.instructions_html ?? undefined}
                expiry={card.expires_at ? new Date(card.expires_at).toLocaleString() : undefined}
              />

              {!expired && card.can_reveal && !secrets[card.network_id] && (
                <CasaButton variant="ghost" onClick={() => reveal(card)}>Reveal password</CasaButton>
              )}
              {notices[card.network_id] && (
                <p className="rounded-lg bg-cp-amber/15 px-3 py-2 text-sm text-cp-amber">{notices[card.network_id]}</p>
              )}
            </div>
          );
        })}
      </div>
    </ResidentShell>
  );
}
