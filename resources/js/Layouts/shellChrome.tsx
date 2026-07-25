import type { ReactNode } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/design';
import { SegmentedControl, useTheme } from '@/design';

export interface NavItem {
  label: string;
  href: string;
  icon?: ReactNode;
  badge?: number;
  active?: boolean;
}

/**
 * Marks the nav item matching the current URL as active (longest-prefix wins),
 * unless the caller set `active` explicitly on any item.
 */
export function useActiveNav(items: NavItem[]): NavItem[] {
  const { url } = usePage();
  if (items.some((item) => item.active !== undefined)) return items;

  const path = url.split('?')[0].split('#')[0];
  let best = '';
  for (const item of items) {
    if ((path === item.href || path.startsWith(`${item.href}/`)) && item.href.length > best.length) {
      best = item.href;
    }
  }
  return items.map((item) => ({ ...item, active: best !== '' && item.href === best }));
}

/** Dark / light theme toggle shared by the glass shells (never the gate). */
export function ThemeToggle() {
  const { theme, setTheme } = useTheme();
  if (theme === 'gate') return null;
  return (
    <SegmentedControl
      aria-label="Theme"
      size="sm"
      value={theme}
      onChange={(v) => setTheme(v as 'dark' | 'light')}
      options={[
        { value: 'dark', label: 'Dusk' },
        { value: 'light', label: 'Light' },
      ]}
    />
  );
}

export function Brand({ subtitle }: { subtitle?: string }) {
  return (
    <div className="flex items-center gap-2.5">
      <span className="grid h-8 w-8 place-items-center rounded-lg bg-cp-gold font-display text-lg font-semibold text-cp-ink">C</span>
      <div className="leading-tight">
        <p className="font-display text-sm text-cp-porcelain">CasaPro OS</p>
        {subtitle && <p className="text-[11px] text-cp-porcelain/50">{subtitle}</p>}
      </div>
    </div>
  );
}

export function SidebarNav({ items }: { items: NavItem[] }) {
  const resolved = useActiveNav(items);
  return (
    <nav className="flex flex-col gap-1">
      {resolved.map((item) => (
        <Link
          key={item.href}
          href={item.href}
          aria-current={item.active ? 'page' : undefined}
          className={cn(
            'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors',
            item.active ? 'bg-cp-gold/15 text-cp-porcelain' : 'text-cp-porcelain/70 hover:bg-white/5 hover:text-cp-porcelain',
          )}
        >
          {item.icon}
          <span className="flex-1">{item.label}</span>
          {item.badge != null && item.badge > 0 && (
            <span className="inline-flex min-w-5 items-center justify-center rounded-full bg-cp-gold px-1.5 text-xs font-semibold text-cp-ink">
              {item.badge}
            </span>
          )}
        </Link>
      ))}
    </nav>
  );
}
