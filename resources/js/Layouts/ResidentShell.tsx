import type { ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { AmbientField, DesignProvider, GlassPanel, SegmentedControl, useTheme } from '@/design';
import { BellIcon, HomeIcon, KeyIcon, UserIcon } from '@/design';
import { Brand, ThemeToggle, type NavItem } from './shellChrome';
import type { TextScale } from '@/design';

export interface ResidentShellProps {
  children: ReactNode;
  title?: string;
  nav?: NavItem[];
}

const DEFAULT_NAV: NavItem[] = [
  { label: 'Home', href: '#', icon: <HomeIcon size={22} />, active: true },
  { label: 'Access', href: '#', icon: <KeyIcon size={22} /> },
  { label: 'Alerts', href: '#', icon: <BellIcon size={22} /> },
  { label: 'Profile', href: '#', icon: <UserIcon size={22} /> },
];

function TextSizeControl() {
  const { textScale, setTextScale } = useTheme();
  return (
    <SegmentedControl<TextScale>
      aria-label="Text size"
      size="sm"
      value={textScale}
      onChange={setTextScale}
      options={[
        { value: 'A', label: 'A' },
        { value: 'A+', label: 'A+' },
        { value: 'A++', label: 'A++' },
      ]}
    />
  );
}

function ResidentInner({ children, title, nav }: ResidentShellProps) {
  const items = nav ?? DEFAULT_NAV;
  return (
    <div className="relative min-h-screen pb-24 sm:pb-0">
      {title && <Head title={title} />}
      <AmbientField />

      <header className="flex items-center justify-between gap-4 p-4">
        <Brand />
        <div className="flex items-center gap-2">
          <TextSizeControl />
          <ThemeToggle />
        </div>
      </header>

      {/* Task-first content: 18px comfortable body, one primary action per screen. */}
      <main className="mx-auto max-w-xl px-4 pt-2 text-[1.125rem] leading-relaxed">{children}</main>

      {/* Bottom tab bar on mobile (tier-2 glass chrome). */}
      <nav className="cp-glass-2 fixed inset-x-0 bottom-0 z-30 flex items-center justify-around px-2 py-2 sm:hidden">
        {items.map((item) => (
          <a
            key={item.href}
            href={item.href}
            aria-current={item.active ? 'page' : undefined}
            className={`flex min-w-16 flex-col items-center gap-1 rounded-xl px-2 py-1.5 text-xs ${
              item.active ? 'text-cp-gold-soft' : 'text-cp-porcelain/60'
            }`}
          >
            {item.icon}
            {item.label}
          </a>
        ))}
      </nav>
    </div>
  );
}

/**
 * Resident app / web shell (R3 Section 3). Task-first frame, glass welcome, plain
 * warm copy, and the A / A+ / A++ text-size control. Least-confident-user floor.
 */
export function ResidentShell(props: ResidentShellProps) {
  return (
    <DesignProvider defaultTheme="dark">
      <ResidentInner {...props} />
    </DesignProvider>
  );
}

export default ResidentShell;
