import type { ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { DesignProvider } from '@/design';
import { Brand } from './shellChrome';

export interface GateTile {
  label: string;
  icon?: ReactNode;
  onSelect?: () => void;
  tone?: 'neutral' | 'positive' | 'critical';
}

export interface GateShellProps {
  children?: ReactNode;
  title?: string;
  /** Amber "last synced" ribbon when the station is offline (R3 Section 2). */
  offline?: { lastSynced: string };
  /** Four verb-labeled home tiles. When provided, renders the gate home frame. */
  tiles?: GateTile[];
}

const TILE_TONE = {
  neutral: 'bg-cp-canopy border-[rgba(246,243,236,0.16)] text-cp-porcelain',
  positive: 'bg-cp-jade border-transparent text-cp-ink',
  critical: 'bg-cp-coral border-transparent text-cp-porcelain',
} as const;

/**
 * Gate station shell (R1 Section 7, R3 Section 2). Opaque gate theme, zero glass,
 * zero gradient, zero ambient motion. Four-tile verb-labeled home, 64px targets,
 * giant type, offline as a designed amber-ribbon state, never an error dead-end.
 */
export function GateShell({ children, title, offline, tiles }: GateShellProps) {
  return (
    <DesignProvider defaultTheme="gate">
      <div className="min-h-screen bg-cp-abyss">
        {title && <Head title={title} />}
        <header className="flex items-center justify-between border-b border-[rgba(246,243,236,0.14)] px-6 py-4">
          <Brand subtitle="Gate station" />
          {offline && (
            <span className="inline-flex items-center gap-2 rounded-lg bg-cp-amber px-3 py-1.5 text-sm font-bold text-cp-ink">
              Offline. Last synced {offline.lastSynced}
            </span>
          )}
        </header>

        <main className="mx-auto max-w-4xl p-6">
          {tiles ? (
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              {tiles.map((tile) => (
                <button
                  key={tile.label}
                  type="button"
                  onClick={tile.onSelect}
                  className={`flex min-h-32 flex-col items-start justify-between rounded-2xl border p-6 text-left ${TILE_TONE[tile.tone ?? 'neutral']}`}
                >
                  <span className="text-3xl">{tile.icon}</span>
                  <span className="text-2xl font-bold">{tile.label}</span>
                </button>
              ))}
            </div>
          ) : (
            children
          )}
        </main>
      </div>
    </DesignProvider>
  );
}

export default GateShell;
