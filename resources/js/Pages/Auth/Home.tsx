import { ResidentShell } from '@/Layouts';
import { GlassPanel, CasaButton } from '@/design';

interface Props {
  auth?: { user?: { name?: string } | null };
}

/**
 * Resident web landing after session login. A task-first entry point; the
 * resident-surface builders extend this with their own home cards.
 */
export default function Home({ auth }: Props) {
  const name = auth?.user?.name ?? 'Resident';

  return (
    <ResidentShell title="Home" home>
      <GlassPanel tier={2} className="p-6">
        <h1 className="mb-1 font-display text-2xl text-cp-porcelain">Welcome, {name}</h1>
        <p className="mb-6 text-sm text-cp-gold-soft">Your estate at a glance.</p>
        <div className="flex flex-wrap gap-3">
          <CasaButton variant="ghost" href="/logout">
            Sign out
          </CasaButton>
        </div>
      </GlassPanel>
    </ResidentShell>
  );
}
