import { QRCodeSVG } from 'qrcode.react';
import { cn } from '../lib/cn';
import { colors } from '../tokens/colors';

export interface QrCardProps {
  value: string;
  label?: string;
  caption?: string;
  size?: number;
  expiry?: string;
  className?: string;
}

/**
 * QR surface. Rendered high-contrast (dark modules on porcelain) for scanability
 * in varied light. Never place a plaintext secret in the value before it should be
 * revealed; callers gate the value (see WifiCard's empty P: segment).
 */
export function QrCard({ value, label, caption, size = 176, expiry, className }: QrCardProps) {
  // The QR SVG renders role="img"; give it an accessible name (axe svg-img-alt).
  // Derive it from the caller's caption/label so screen readers announce what the
  // code is, defaulting to a generic name when neither is supplied.
  const accessibleName = caption ? `${label ?? 'Access code'} QR: ${caption}` : `${label ?? 'Access code'} QR`;
  return (
    <div className={cn('flex flex-col items-center gap-3', className)}>
      {label && <p className="text-sm font-medium text-cp-porcelain">{label}</p>}
      <div className="rounded-2xl bg-cp-porcelain p-3.5 shadow-lg">
        <QRCodeSVG value={value} size={size} fgColor={colors.ink} bgColor={colors.porcelain} level="M" title={accessibleName} aria-label={accessibleName} />
      </div>
      {caption && <p className="text-center font-mono text-xs text-cp-porcelain/60">{caption}</p>}
      {expiry && <p className="text-center text-xs text-cp-amber">Expires {expiry}</p>}
    </div>
  );
}
