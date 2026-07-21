import type { ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { AmbientField, DesignProvider, GlassPanel } from '@/design';
import { HomeIcon, InfoIcon, ShieldIcon, UserIcon } from '@/design';
import { Brand, SidebarNav, ThemeToggle, type NavItem } from './shellChrome';

export interface HQShellProps {
  children: ReactNode;
  title?: string;
  nav?: NavItem[];
}

const DEFAULT_NAV: NavItem[] = [
  { label: 'Estates', href: '#', icon: <HomeIcon size={18} />, active: true },
  { label: 'Members', href: '#', icon: <UserIcon size={18} /> },
  { label: 'Audit', href: '#', icon: <ShieldIcon size={18} /> },
  { label: 'Platform', href: '#', icon: <InfoIcon size={18} /> },
];

/** HQ admin surfaces (impersonation, audit, platform). Same glass system, HQ nav. */
export function HQShell({ children, title, nav }: HQShellProps) {
  return (
    <DesignProvider defaultTheme="dark">
      <div className="relative min-h-screen">
        {title && <Head title={title} />}
        <AmbientField />
        <div className="mx-auto flex max-w-[1400px] flex-col lg:flex-row">
          <aside className="lg:sticky lg:top-0 lg:h-screen lg:w-60 lg:shrink-0 lg:p-3">
            <GlassPanel tier={2} className="flex h-full flex-col gap-6 p-4">
              <Brand subtitle="HQ" />
              <SidebarNav items={nav ?? DEFAULT_NAV} />
            </GlassPanel>
          </aside>
          <main className="min-w-0 flex-1 p-4 lg:p-6">
            <header className="mb-5 flex items-center justify-between gap-4">
              <h1 className="font-display text-2xl text-cp-porcelain">{title ?? 'HQ'}</h1>
              <ThemeToggle />
            </header>
            {children}
          </main>
        </div>
      </div>
    </DesignProvider>
  );
}

export default HQShell;
