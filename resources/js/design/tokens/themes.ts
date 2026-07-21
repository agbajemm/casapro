/**
 * Named themes (SYNTHESIS 1.1, 1.4, R1 Section 7). Applied as attributes on <html>
 * (data-theme, data-density, data-text-scale) plus the .dark / .light class, never
 * as inline styles, so the nonce CSP holds.
 */
export type Theme = 'dark' | 'light' | 'gate';
export type Density = 'comfortable' | 'compact';

export const themes: Record<Theme, { label: string; glass: boolean; ambient: boolean }> = {
  dark: { label: 'Dusk (default dark)', glass: true, ambient: true },
  light: { label: 'First light', glass: true, ambient: true },
  gate: { label: 'Gate station (opaque)', glass: false, ambient: false },
};

export const densities: Record<Density, { label: string; rowPx: number }> = {
  comfortable: { label: 'Comfortable', rowPx: 52 },
  compact: { label: 'Compact', rowPx: 40 },
};
