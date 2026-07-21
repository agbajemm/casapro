import { useState, type ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { AmbientField, DesignProvider, GlassPanel, SegmentedControl, useTheme } from '@/design';
import { HomeIcon, InboxIcon, InfoIcon } from '@/design';
import { Brand, SidebarNav, ThemeToggle, type NavItem } from './shellChrome';

export interface ConsoleShellProps {
  children: ReactNode;
  title?: string;
  nav?: NavItem[];
  role?: 'manager' | 'accountant' | 'facility';
  approvalsCount?: number;
  /** Switch into the gate variant (opaque gate theme) from within the console. */
  gateVariant?: boolean;
}

const DEFAULT_NAV: NavItem[] = [
  { label: 'Overview', href: '#', icon: <HomeIcon size={18} />, active: true },
  { label: 'Money', href: '#', icon: <InfoIcon size={18} /> },
  { label: 'Operations', href: '#', icon: <InfoIcon size={18} /> },
  { label: 'Approvals', href: '#', icon: <InboxIcon size={18} /> },
];

function ConsoleInner({ children, title, nav, approvalsCount = 0 }: ConsoleShellProps) {
  const { density, setDensity } = useTheme();
  const items = (nav ?? DEFAULT_NAV).map((n) =>
    n.label === 'Approvals' ? { ...n, badge: approvalsCount } : n,
  );

  return (
    <div className="relative min-h-screen">
      {title && <Head title={title} />}
      <AmbientField />
      <div className="mx-auto flex max-w-[1400px] flex-col lg:flex-row">
        {/* Sidebar: tier-2 glass chrome. */}
        <aside className="lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:p-3">
          <GlassPanel tier={2} className="flex h-full flex-col gap-6 p-4">
            <Brand subtitle="Estate console" />
            <SidebarNav items={items} />
            <div className="mt-auto">
              <p className="mb-1.5 text-xs text-cp-porcelain/50">Row density</p>
              <SegmentedControl
                aria-label="Row density"
                size="sm"
                value={density}
                onChange={setDensity}
                options={[
                  { value: 'comfortable', label: 'Comfortable' },
                  { value: 'compact', label: 'Compact' },
                ]}
              />
            </div>
          </GlassPanel>
        </aside>

        <main className="min-w-0 flex-1 p-4 lg:p-6">
          <header className="mb-5 flex items-center justify-between gap-4">
            <h1 className="font-display text-2xl text-cp-porcelain">{title ?? 'Console'}</h1>
            <ThemeToggle />
          </header>
          {children}
        </main>
      </div>
    </div>
  );
}

/**
 * Estate manager / accountant console (R3 Section 4). DataTable-first, density
 * toggle, role-default landing, Approvals inbox badge in the nav. Uses the
 * console-density surface for dense screens.
 */
export function ConsoleShell(props: ConsoleShellProps) {
  return (
    <DesignProvider defaultTheme={props.gateVariant ? 'gate' : 'dark'} defaultDensity="comfortable">
      <ConsoleInner {...props} />
    </DesignProvider>
  );
}

export default ConsoleShell;
