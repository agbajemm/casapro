import { type ReactNode } from 'react';
import { motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { useTheme } from '../theme/DesignProvider';
import { ChevronDownIcon } from './icons';
import { listContainer, listItem } from '../motion/presets';

export interface Column<T> {
  key: string;
  header: ReactNode;
  render?: (row: T) => ReactNode;
  align?: 'left' | 'right' | 'center';
  sortable?: boolean;
  width?: string;
  /** Sticky first column for identity (unit or name). */
  sticky?: boolean;
}

export interface DataTableProps<T> {
  columns: Column<T>[];
  rows: T[];
  rowKey: (row: T) => string;
  loading?: boolean;
  density?: 'comfortable' | 'compact';
  selectable?: boolean;
  selectedKeys?: string[];
  onSelectionChange?: (keys: string[]) => void;
  /** Persistent bulk-action bar content, shown while a selection exists. */
  bulkActions?: ReactNode;
  stickyFirstColumn?: boolean;
  emptyState?: ReactNode;
  sort?: { key: string; direction: 'asc' | 'desc' };
  onSort?: (key: string) => void;
  className?: string;
}

/**
 * The console workhorse (R3 Section 4). Sticky header and first column, skeleton
 * rows, density toggle (defaults to the theme density), multi-select with a
 * persistent bulk-action bar. No blur on rows ever (R1 ban 2); the table lives on
 * the console-density surface. Money columns should use AmountText so they scan.
 */
export function DataTable<T>({
  columns,
  rows,
  rowKey,
  loading = false,
  density,
  selectable = false,
  selectedKeys = [],
  onSelectionChange,
  bulkActions,
  stickyFirstColumn = true,
  emptyState,
  sort,
  onSort,
  className,
}: DataTableProps<T>) {
  const { density: themeDensity } = useTheme();
  const effectiveDensity = density ?? themeDensity;
  const cellPad = effectiveDensity === 'compact' ? 'px-3 py-1.5 text-sm' : 'px-4 py-3';

  const allSelected = rows.length > 0 && selectedKeys.length === rows.length;
  const toggleAll = () => onSelectionChange?.(allSelected ? [] : rows.map(rowKey));
  const toggleRow = (key: string) =>
    onSelectionChange?.(selectedKeys.includes(key) ? selectedKeys.filter((k) => k !== key) : [...selectedKeys, key]);

  const alignClass = (a?: Column<T>['align']) => (a === 'right' ? 'text-right' : a === 'center' ? 'text-center' : 'text-left');

  return (
    <div className={cn('cp-console-density relative', className)}>
      <div className="overflow-x-auto rounded-2xl border border-white/10">
        <table className="w-full border-collapse text-left">
          <thead className="sticky top-0 z-10 bg-cp-canopy/95 backdrop-blur-sm">
            <tr className="border-b border-white/12">
              {selectable && (
                <th className="w-10 px-4 py-3">
                  <input type="checkbox" checked={allSelected} onChange={toggleAll} aria-label="Select all rows" className="accent-cp-gold" />
                </th>
              )}
              {columns.map((col, i) => {
                const isSticky = stickyFirstColumn && (col.sticky || i === 0);
                const sorted = sort?.key === col.key;
                return (
                  <th
                    key={col.key}
                    style={{ width: col.width }}
                    className={cn(
                      'px-4 py-3 text-xs font-semibold uppercase tracking-wider text-cp-porcelain/60',
                      alignClass(col.align),
                      isSticky && 'sticky left-0 z-20 bg-cp-canopy/95',
                    )}
                  >
                    {col.sortable ? (
                      <button type="button" onClick={() => onSort?.(col.key)} className="inline-flex items-center gap-1 hover:text-cp-porcelain">
                        {col.header}
                        <ChevronDownIcon size={13} className={cn('transition-transform', sorted && sort?.direction === 'asc' && 'rotate-180', !sorted && 'opacity-30')} />
                      </button>
                    ) : (
                      col.header
                    )}
                  </th>
                );
              })}
            </tr>
          </thead>
          <motion.tbody variants={listContainer} initial="initial" animate="animate">
            {loading ? (
              Array.from({ length: 6 }).map((_, r) => (
                <tr key={r} className="border-b border-white/6">
                  {selectable && <td className="px-4 py-3" />}
                  {columns.map((col) => (
                    <td key={col.key} className={cellPad}>
                      <div className="cp-skeleton h-4 w-full max-w-[8rem]" />
                    </td>
                  ))}
                </tr>
              ))
            ) : rows.length === 0 ? (
              <tr>
                <td colSpan={columns.length + (selectable ? 1 : 0)}>{emptyState ?? <div className="px-4 py-10 text-center text-sm text-cp-porcelain/50">No records.</div>}</td>
              </tr>
            ) : (
              rows.map((row) => {
                const key = rowKey(row);
                const selected = selectedKeys.includes(key);
                return (
                  <motion.tr
                    key={key}
                    variants={listItem}
                    className={cn('border-b border-white/6 transition-colors hover:bg-white/4', selected && 'bg-cp-gold/8')}
                  >
                    {selectable && (
                      <td className="px-4 py-3">
                        <input type="checkbox" checked={selected} onChange={() => toggleRow(key)} aria-label="Select row" className="accent-cp-gold" />
                      </td>
                    )}
                    {columns.map((col, i) => {
                      const isSticky = stickyFirstColumn && (col.sticky || i === 0);
                      return (
                        <td
                          key={col.key}
                          className={cn(cellPad, alignClass(col.align), 'text-cp-porcelain/90', isSticky && 'sticky left-0 bg-cp-canopy/90')}
                        >
                          {col.render ? col.render(row) : (row as Record<string, ReactNode>)[col.key]}
                        </td>
                      );
                    })}
                  </motion.tr>
                );
              })
            )}
          </motion.tbody>
        </table>
      </div>

      {/* Persistent bulk-action bar: docked while a selection exists (R3 Section 4). */}
      {selectable && selectedKeys.length > 0 && (
        <div className="cp-glass-2 sticky bottom-4 z-30 mt-3 flex items-center gap-3 p-3">
          <span className="text-sm text-cp-porcelain">
            {selectedKeys.length} selected
          </span>
          <button type="button" onClick={() => onSelectionChange?.([])} className="text-xs text-cp-porcelain/60 hover:text-cp-porcelain">
            Clear
          </button>
          <div className="ml-auto flex items-center gap-2">{bulkActions}</div>
        </div>
      )}
    </div>
  );
}
