import { motion } from 'framer-motion';
import { cn } from '../lib/cn';
import { unreadDividerMotion } from '../motion/presets';

export interface UnreadDividerProps {
  label?: string;
  className?: string;
}

/** The "new messages" line (A5). Jade hairline, fades in, never slides or bounces. */
export function UnreadDivider({ label = 'New messages', className }: UnreadDividerProps) {
  return (
    <motion.div variants={unreadDividerMotion} initial="initial" animate="animate" className={cn('my-3 flex items-center gap-3', className)}>
      <span className="h-px flex-1 bg-cp-jade/40" />
      <span className="rounded-full bg-cp-jade/15 px-2.5 py-0.5 text-xs font-medium text-cp-jade">{label}</span>
      <span className="h-px flex-1 bg-cp-jade/40" />
    </motion.div>
  );
}
