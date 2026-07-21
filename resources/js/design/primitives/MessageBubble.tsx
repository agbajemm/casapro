import type { ReactNode } from 'react';
import { motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { messageSlideIn } from '../motion/presets';

type Variant = 'sent' | 'received' | 'system';

export interface MessageBubbleProps {
  variant: Variant;
  author?: string;
  time?: string;
  /** Optimistic own message not yet acknowledged (renders at reduced opacity). */
  pending?: boolean;
  children: ReactNode;
  className?: string;
}

/**
 * M14 bubble (R1 Section 8). NEVER blurred: sent is a gradient-solid (reads as
 * "mine"), received is a flat translucent fill, system is a quiet centered pill.
 * Only the channel header and Composer blur, so a long list scrolls at 60fps.
 */
export function MessageBubble({ variant, author, time, pending = false, children, className }: MessageBubbleProps) {
  if (variant === 'system') {
    return (
      <div className="flex justify-center py-1.5">
        <span className="rounded-full bg-white/5 px-3 py-1 text-xs text-cp-gold-soft">{children}</span>
      </div>
    );
  }

  const sent = variant === 'sent';
  return (
    <motion.div
      variants={messageSlideIn}
      initial="initial"
      animate="animate"
      className={cn('flex w-full', sent ? 'justify-end' : 'justify-start', className)}
    >
      <div
        className={cn(
          'max-w-[78%] rounded-2xl px-3.5 py-2.5',
          sent
            ? 'rounded-br-md bg-gradient-to-br from-cp-canopy-2 to-cp-canopy text-cp-porcelain'
            : 'rounded-bl-md border border-white/12 bg-white/8 text-cp-porcelain',
          pending && 'opacity-60',
        )}
      >
        {author && !sent && <p className="mb-0.5 text-xs font-medium text-cp-gold-soft">{author}</p>}
        <div className="text-sm leading-relaxed">{children}</div>
        {time && <p className={cn('mt-1 font-mono text-[11px]', sent ? 'text-cp-porcelain/50' : 'text-cp-porcelain/40')}>{time}</p>}
      </div>
    </motion.div>
  );
}
