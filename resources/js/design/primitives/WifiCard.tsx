import { useCallback, useState } from 'react';
import { QRCodeSVG } from 'qrcode.react';
import { cn } from '../lib/cn';
import { colors } from '../tokens/colors';
import { GlassPanel } from './GlassPanel';
import { SanitizedHtml } from './SanitizedHtml';
import { EyeIcon, WifiIcon } from './icons';

export interface WifiCardProps {
  ssid: string;
  password: string;
  security?: 'WPA' | 'WEP' | 'nopass';
  hidden?: boolean;
  /** Rich-text join instructions, rendered through the sanitizer only. */
  instructions?: string;
  expiry?: string;
  className?: string;
}

function escapeWifi(value: string): string {
  return value.replace(/([\\;,:"])/g, '\\$1');
}

/**
 * WiFi credential (M9). Reveal-on-hold password: the plaintext is never in the DOM
 * before a successful reveal, and the base WIFI QR carries an empty P: segment
 * until revealed (b7 checklist 12). Native WIFI QR joins in one tap on iOS/Android.
 */
export function WifiCard({ ssid, password, security = 'WPA', hidden = false, instructions, expiry, className }: WifiCardProps) {
  const [revealed, setRevealed] = useState(false);

  const qrValue = revealed
    ? `WIFI:T:${security};S:${escapeWifi(ssid)};P:${escapeWifi(password)};${hidden ? 'H:true;' : ''};`
    : `WIFI:T:${security};S:${escapeWifi(ssid)};P:;${hidden ? 'H:true;' : ''};`;

  const hold = useCallback(() => setRevealed(true), []);
  const release = useCallback(() => setRevealed(false), []);

  return (
    <GlassPanel tier={2} className={cn('p-5', className)}>
      <div className="flex items-center gap-2 text-cp-gold-soft">
        <WifiIcon size={18} />
        <span className="text-sm font-medium">WiFi</span>
      </div>

      <div className="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div className="min-w-0">
          <p className="text-xs uppercase tracking-wider text-cp-porcelain/70">Network</p>
          <p className="truncate font-mono text-lg text-cp-porcelain">{ssid}</p>

          <p className="mt-3 text-xs uppercase tracking-wider text-cp-porcelain/70">Password</p>
          <div className="flex items-center gap-2">
            <span className={cn('font-mono text-lg text-cp-porcelain', !revealed && 'cp-blur-secret')} aria-hidden={!revealed}>
              {revealed ? password : '••••••••••'}
            </span>
          </div>
          <button
            type="button"
            onPointerDown={hold}
            onPointerUp={release}
            onPointerLeave={release}
            onKeyDown={(e) => e.key === 'Enter' && setRevealed((r) => !r)}
            className="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-white/15 px-2.5 py-1 text-xs text-cp-porcelain/80 hover:bg-white/5"
            aria-pressed={revealed}
          >
            <EyeIcon size={14} />
            {revealed ? 'Release to hide' : 'Hold to reveal'}
          </button>
        </div>

        <div className="shrink-0 self-center rounded-2xl bg-cp-porcelain p-2.5">
          {/* The QR SVG renders role="img"; name it for screen readers (axe
              svg-img-alt). Name the network only, never the password. */}
          <QRCodeSVG
            value={qrValue}
            size={116}
            fgColor={colors.ink}
            bgColor={colors.porcelain}
            level="M"
            title={`WiFi join code for ${ssid}`}
            aria-label={`WiFi join code for ${ssid}`}
          />
        </div>
      </div>

      {instructions && <SanitizedHtml html={instructions} className="mt-4 text-sm" />}
      {expiry && <p className="mt-3 text-xs text-cp-amber">Access ends {expiry}</p>}
    </GlassPanel>
  );
}
