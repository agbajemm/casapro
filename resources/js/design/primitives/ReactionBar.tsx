import { useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { reactionBloom, reactionGlow } from '../motion/presets';

export interface Reaction {
  emoji: string;
  count: number;
  reacted: boolean;
}

export interface ReactionBarProps {
  reactions: Reaction[];
  onReact: (emoji: string) => void;
  /** The fixed reaction set (A5). Absorbs "noted, thanks" noise. */
  options?: string[];
  className?: string;
}

const DEFAULT_OPTIONS = ['👍', '❤️', '👏', '😂', '😢', '🔥'];

/**
 * Reaction chips plus a quick-add popover. Bloom is a glow, not an overshoot pop
 * (R2 Decision 5): the emoji scales 0.8 to 1 while a jade/gold glow blooms and
 * fades. Suppressed to a fade under reduced motion by the app-root policy.
 */
export function ReactionBar({ reactions, onReact, options = DEFAULT_OPTIONS, className }: ReactionBarProps) {
  const [open, setOpen] = useState(false);
  const [bloomKey, setBloomKey] = useState<string | null>(null);

  const react = (emoji: string) => {
    setBloomKey(emoji + Date.now());
    onReact(emoji);
    setOpen(false);
  };

  return (
    <div className={cn('flex flex-wrap items-center gap-1.5', className)}>
      {reactions.map((r) => (
        <button
          key={r.emoji}
          type="button"
          onClick={() => react(r.emoji)}
          className={cn(
            'relative inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs',
            r.reacted ? 'border-cp-jade/50 bg-cp-jade/15 text-cp-porcelain' : 'border-white/12 bg-white/5 text-cp-porcelain/80 hover:bg-white/8',
          )}
        >
          <motion.span key={bloomKey === r.emoji ? bloomKey : undefined} variants={reactionBloom} initial="initial" animate="animate">
            {r.emoji}
          </motion.span>
          <span className="font-mono">{r.count}</span>
          <AnimatePresence>
            {bloomKey?.startsWith(r.emoji) && (
              <motion.span
                variants={reactionGlow}
                initial="initial"
                animate="animate"
                exit={{ opacity: 0 }}
                className="pointer-events-none absolute inset-0 rounded-full bg-cp-jade/40 blur-md"
                aria-hidden="true"
              />
            )}
          </AnimatePresence>
        </button>
      ))}

      <div className="relative">
        <button
          type="button"
          onClick={() => setOpen((o) => !o)}
          aria-label="Add reaction"
          className="inline-flex h-6 w-6 items-center justify-center rounded-full border border-white/12 bg-white/5 text-cp-porcelain/60 hover:bg-white/8"
        >
          +
        </button>
        <AnimatePresence>
          {open && (
            <motion.div
              initial={{ opacity: 0, scale: 0.96 }}
              animate={{ opacity: 1, scale: 1 }}
              exit={{ opacity: 0, scale: 0.98 }}
              style={{ transformOrigin: 'bottom left' }}
              className="cp-glass-2 absolute bottom-8 left-0 z-20 flex gap-1 p-1.5"
            >
              {options.map((emoji) => (
                <button key={emoji} type="button" onClick={() => react(emoji)} className="rounded-lg px-1.5 py-1 text-lg hover:bg-white/10">
                  {emoji}
                </button>
              ))}
            </motion.div>
          )}
        </AnimatePresence>
      </div>
    </div>
  );
}
