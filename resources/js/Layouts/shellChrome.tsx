import type { ReactNode } from 'react';
import { cn } from '@/design';
import { SegmentedControl, useTheme } from '@/design';

export interface NavItem {
  label: string;
  href: string;
  icon?: ReactNode;
  badge?: number;
  active?: boolean;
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
  return (
    <nav className="flex flex-col gap-1">
      {items.map((item) => (
        <a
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
        </a>
      ))}
    </nav>
  );
}
