import { useEffect, type ReactNode } from 'react';
import { createPortal } from 'react-dom';
import { AnimatePresence, motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { modalMotion, scrimMotion } from '../motion/presets';
import { XIcon } from './icons';

export interface GlassModalProps {
  open: boolean;
  onClose: () => void;
  title?: string;
  size?: 'sm' | 'md' | 'lg';
  children: ReactNode;
  footer?: ReactNode;
  dismissable?: boolean;
}

const SIZE = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl' } as const;

/**
 * Tier-3 glass modal. 240ms scale-and-fade choreography with a pre-rendered
 * backdrop whose opacity animates (never an animated blur radius). Escape and
 * backdrop click close when dismissable. Text-heavy body carries the auto scrim.
 */
export function GlassModal({ open, onClose, title, size = 'md', children, footer, dismissable = true }: GlassModalProps) {
  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape' && dismissable) onClose();
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [open, dismissable, onClose]);

  if (typeof document === 'undefined') return null;

  return createPortal(
    <AnimatePresence>
      {open && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
          <motion.div
            variants={scrimMotion}
            initial="initial"
            animate="animate"
            exit="exit"
            onClick={dismissable ? onClose : undefined}
            className="absolute inset-0 bg-black/45 backdrop-blur-[8px]"
            aria-hidden="true"
          />
          <motion.div
            variants={modalMotion}
            initial="initial"
            animate="animate"
            exit="exit"
            role="dialog"
            aria-modal="true"
            aria-label={title}
            className={cn('cp-glass-3 relative w-full p-6', SIZE[size])}
          >
            <div className="cp-scrim" aria-hidden="true" />
            <div className="relative">
              {(title || dismissable) && (
                <div className="mb-4 flex items-start justify-between gap-4">
                  {title && <h2 className="font-display text-xl text-cp-porcelain">{title}</h2>}
                  {dismissable && (
                    <button type="button" onClick={onClose} aria-label="Close" className="ml-auto text-cp-porcelain/60 hover:text-cp-porcelain">
                      <XIcon />
                    </button>
                  )}
                </div>
              )}
              <div className="text-cp-porcelain/90">{children}</div>
              {footer && <div className="mt-6 flex justify-end gap-3">{footer}</div>}
            </div>
          </motion.div>
        </div>
      )}
    </AnimatePresence>,
    document.body,
  );
}
