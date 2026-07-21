import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { toastMotion } from '../motion/presets';
import { AlertIcon, CheckIcon, InfoIcon, XIcon } from './icons';

type ToastTone = 'info' | 'positive' | 'warning' | 'critical';

export interface ToastOptions {
  tone?: ToastTone;
  title: string;
  description?: string;
  duration?: number;
}

interface ToastItem extends ToastOptions {
  id: number;
}

interface ToastContextValue {
  toast: (opts: ToastOptions) => void;
}

const ToastContext = createContext<ToastContextValue | null>(null);

export function useToast(): ToastContextValue {
  const ctx = useContext(ToastContext);
  if (!ctx) throw new Error('useToast must be used within <DesignProvider>');
  return ctx;
}

const TONE_ICON: Record<ToastTone, ReactNode> = {
  info: <InfoIcon size={18} />,
  positive: <CheckIcon size={18} />,
  warning: <AlertIcon size={18} />,
  critical: <AlertIcon size={18} />,
};
const TONE_ACCENT: Record<ToastTone, string> = {
  info: 'text-cp-gold',
  positive: 'text-cp-jade',
  warning: 'text-cp-amber',
  critical: 'text-cp-coral',
};

let nextId = 1;

export function ToastProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState<ToastItem[]>([]);

  const dismiss = useCallback((id: number) => {
    setItems((prev) => prev.filter((t) => t.id !== id));
  }, []);

  const toast = useCallback((opts: ToastOptions) => {
    const id = nextId++;
    setItems((prev) => [...prev, { id, ...opts }]);
  }, []);

  return (
    <ToastContext.Provider value={{ toast }}>
      {children}
      <div className="pointer-events-none fixed inset-x-0 bottom-0 z-[60] flex flex-col items-center gap-2 p-4 sm:items-end">
        <AnimatePresence>
          {items.map((t) => (
            <ToastCard key={t.id} item={t} onDismiss={() => dismiss(t.id)} />
          ))}
        </AnimatePresence>
      </div>
    </ToastContext.Provider>
  );
}

function ToastCard({ item, onDismiss }: { item: ToastItem; onDismiss: () => void }) {
  const tone = item.tone ?? 'info';
  useEffect(() => {
    const timer = setTimeout(onDismiss, item.duration ?? 5000);
    return () => clearTimeout(timer);
  }, [item.duration, onDismiss]);

  return (
    <motion.div
      layout
      variants={toastMotion}
      initial="initial"
      animate="animate"
      exit="exit"
      role="status"
      aria-live="polite"
      className={cn('cp-glass-2 pointer-events-auto flex w-full max-w-sm items-start gap-3 p-3.5')}
    >
      <span className={cn('mt-0.5 shrink-0', TONE_ACCENT[tone])}>{TONE_ICON[tone]}</span>
      <div className="min-w-0 flex-1">
        {/* Server strings render as text, never HTML (b7 checklist 17). */}
        <p className="text-sm font-medium text-cp-porcelain">{item.title}</p>
        {item.description && <p className="mt-0.5 text-xs text-cp-porcelain/70">{item.description}</p>}
      </div>
      <button type="button" onClick={onDismiss} aria-label="Dismiss" className="shrink-0 text-cp-porcelain/50 hover:text-cp-porcelain">
        <XIcon size={16} />
      </button>
    </motion.div>
  );
}
