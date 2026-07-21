import { useEffect, type ReactNode } from 'react';
import { createPortal } from 'react-dom';
import { AnimatePresence, motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { scrimMotion, sheetMotion } from '../motion/presets';

export interface SheetProps {
  open: boolean;
  onClose: () => void;
  title?: string;
  side?: 'bottom';
  children: ReactNode;
  className?: string;
}

/**
 * Bottom sheet. Rises from the edge over 320ms. The one place a critically-damped
 * drag-to-dismiss spring is permitted (R2 Section 3); this base implementation
 * uses the tween entrance and a tap-scrim close.
 */
export function Sheet({ open, onClose, title, children, className }: SheetProps) {
  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [open, onClose]);

  if (typeof document === 'undefined') return null;

  return createPortal(
    <AnimatePresence>
      {open && (
        <div className="fixed inset-0 z-50 flex items-end justify-center">
          <motion.div
            variants={scrimMotion}
            initial="initial"
            animate="animate"
            exit="exit"
            onClick={onClose}
            className="absolute inset-0 bg-black/45"
            aria-hidden="true"
          />
          <motion.div
            variants={sheetMotion}
            initial="initial"
            animate="animate"
            exit="exit"
            role="dialog"
            aria-modal="true"
            aria-label={title}
            className={cn('cp-glass-3 relative w-full max-w-xl rounded-b-none p-5 pb-8', className)}
          >
            <div className="mx-auto mb-4 h-1 w-10 rounded-full bg-white/25" aria-hidden="true" />
            <div className="cp-scrim" aria-hidden="true" />
            <div className="relative">
              {title && <h2 className="mb-3 font-display text-lg text-cp-porcelain">{title}</h2>}
              {children}
            </div>
          </motion.div>
        </div>
      )}
    </AnimatePresence>,
    document.body,
  );
}
