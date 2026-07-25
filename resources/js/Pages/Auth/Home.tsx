import { router } from '@inertiajs/react';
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

  const tasks = [
    { label: 'My badge', href: '/badge' },
    { label: 'Access codes', href: '/access-codes' },
    { label: 'Wi-Fi', href: '/wifi' },
    { label: 'Deliveries', href: '/deliveries' },
    { label: 'Messages', href: '/messaging' },
  ];

  return (
    <ResidentShell title="Home">
      <GlassPanel tier={2} className="p-6">
        <h1 className="mb-1 font-display text-2xl text-cp-porcelain">Welcome, {name}</h1>
        <p className="mb-6 text-sm text-cp-gold-soft">Your estate at a glance.</p>
        <div className="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
          {tasks.map((task) => (
            <CasaButton key={task.href} variant="ghost" href={task.href} fullWidth>
              {task.label}
            </CasaButton>
          ))}
        </div>
        <div className="flex flex-wrap gap-3">
          {/* /logout is POST-only: a plain link would 405. */}
          <CasaButton variant="ghost" onClick={() => router.post('/logout')}>
            Sign out
          </CasaButton>
        </div>
      </GlassPanel>
    </ResidentShell>
  );
}
