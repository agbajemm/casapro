import { Head } from '@inertiajs/react';
import { StayerShell } from '@/Layouts';
import {
    BadgeCard,
    CasaButton,
    GlassPanel,
    QrCard,
    SanitizedHtml,
    StatusChip,
    WifiCard,
} from '@/design';

/*
 * Stayer first five minutes (SYNTHESIS 2.4, binding). App-free web-first welcome
 * pack: STAYER badge, gate code big plus QR, WiFi card reveal-on-hold with a
 * native WIFI QR, and a one-tap house rules action. Every credential shows its
 * expiry. Payload mirrors POST /shortlet/bookings/{booking}/check-in.
 */

interface Provisioning {
    badge: { type: string; token: string; name: string; unit_label: string; estate: string; verify_url: string; expires_at: string } | null;
    gate_code: { code: string | null; qr_token: string; window_start: string; window_end: string; max_uses: number | null } | null;
    wifi_card: { ssid: string; reveal_token: string | null; wifi_qr: string; expires_at: string } | null;
    welcome_pack: { checkin_instructions_html: string; support_phone: string | null; house_rules_ack_required: boolean; amenities: string[] };
}

interface Props {
    booking: { id: number; status: string; check_in: string; check_out: string; verification_state: string };
    provisioning: Provisioning | null;
    estateName?: string;
}

function expiry(iso?: string): string | undefined {
    return iso ? new Date(iso).toLocaleString('en-NG', { timeZone: 'Africa/Lagos', dateStyle: 'medium', timeStyle: 'short' }) : undefined;
}

export default function StayWelcome({ booking, provisioning, estateName }: Props) {
    const p = provisioning;

    return (
        <StayerShell title="Your stay" estateName={estateName}>
            <Head title="Your stay" />
            <div className="mx-auto max-w-md space-y-5 p-4">
                <header className="space-y-1">
                    <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Welcome</p>
                    <h1 className="font-display text-2xl text-cp-porcelain">You are checked in</h1>
                    <p className="text-sm text-cp-porcelain/70">
                        {booking.check_in} to {booking.check_out}
                    </p>
                </header>

                {!p && (
                    <GlassPanel tier={2} className="p-5">
                        <StatusChip label="Awaiting check-in" tone="pending" />
                        <p className="mt-3 text-sm text-cp-porcelain/70">
                            Your host will complete check-in shortly. Your badge, gate code, and WiFi appear here the moment they do.
                        </p>
                    </GlassPanel>
                )}

                {p?.badge && (
                    <BadgeCard
                        name={p.badge.name}
                        unit={p.badge.unit_label}
                        role="STAYER"
                        estate={p.badge.estate}
                        status="active"
                        validUntil={expiry(p.badge.expires_at)}
                    />
                )}

                {p?.gate_code && (
                    <GlassPanel tier={2} className="space-y-3 p-5 text-center">
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Gate code</p>
                        <p className="font-mono text-5xl font-bold tracking-[0.2em] text-cp-porcelain">{p.gate_code.code ?? '------'}</p>
                        <QrCard value={p.gate_code.qr_token} label="Scan at the gate" expiry={expiry(p.gate_code.window_end)} size={160} />
                    </GlassPanel>
                )}

                {p?.wifi_card && (
                    <WifiCard
                        ssid={p.wifi_card.ssid}
                        password={p.wifi_card.reveal_token ?? ''}
                        instructions={p.welcome_pack.checkin_instructions_html}
                        expiry={expiry(p.wifi_card.expires_at)}
                    />
                )}

                {p && (
                    <GlassPanel tier={1} className="space-y-4 p-5">
                        <SanitizedHtml html={p.welcome_pack.checkin_instructions_html} className="text-sm text-cp-porcelain/80" />
                        <div className="flex flex-wrap gap-2">
                            {p.welcome_pack.amenities.map((a) => (
                                <StatusChip key={a} label={a} tone="info" />
                            ))}
                        </div>
                        {p.welcome_pack.house_rules_ack_required && (
                            <CasaButton variant="primary" fullWidth href={`/stay/${booking.id}/house-rules`}>
                                Read and accept house rules
                            </CasaButton>
                        )}
                        {p.welcome_pack.support_phone && (
                            <p className="text-center text-xs text-cp-porcelain/60">Support: {p.welcome_pack.support_phone}</p>
                        )}
                    </GlassPanel>
                )}
            </div>
        </StayerShell>
    );
}
