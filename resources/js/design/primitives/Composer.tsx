import { useState, type ReactNode } from 'react';
import { cn } from '../lib/cn';
import { CasaButton } from './CasaButton';

export interface ComposerProps {
  value: string;
  onChange: (value: string) => void;
  onSend: () => void;
  placeholder?: string;
  disabled?: boolean;
  /** Per-channel slow mode remaining seconds; disables send while counting down. */
  slowModeSeconds?: number;
  /** @everyone is offered only to channel admins (A5); non-admins never see it. */
  canMentionEveryone?: boolean;
  attachmentSlot?: ReactNode;
  mentionSlot?: ReactNode;
  className?: string;
}

/**
 * M14 Composer. Tier-2 glass fixed chrome (the content scrolls softly behind it).
 * Enter sends, Shift+Enter newlines. @everyone is not rendered to non-admins, so
 * the fatigue pathology is prevented at the interaction layer (R3 Section 8).
 */
export function Composer({
  value,
  onChange,
  onSend,
  placeholder = 'Message the channel',
  disabled,
  slowModeSeconds,
  canMentionEveryone = false,
  attachmentSlot,
  mentionSlot,
  className,
}: ComposerProps) {
  const [focused, setFocused] = useState(false);
  const blocked = disabled || (slowModeSeconds != null && slowModeSeconds > 0);

  const submit = () => {
    if (!blocked && value.trim()) onSend();
  };

  return (
    <div className={cn('cp-glass-2 p-2.5', className)}>
      {mentionSlot && <div className="mb-2">{mentionSlot}</div>}
      <div className="flex items-end gap-2">
        {attachmentSlot}
        <textarea
          value={value}
          onChange={(e) => onChange(e.target.value)}
          onFocus={() => setFocused(true)}
          onBlur={() => setFocused(false)}
          onKeyDown={(e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
              e.preventDefault();
              submit();
            }
          }}
          placeholder={placeholder}
          rows={1}
          disabled={disabled}
          className="max-h-32 flex-1 resize-none bg-transparent px-2 py-2 text-sm text-cp-porcelain outline-none placeholder-cp-porcelain/40"
        />
        <CasaButton size="sm" onClick={submit} disabled={blocked || !value.trim()}>
          Send
        </CasaButton>
      </div>
      <div className="flex items-center justify-between px-2 pt-1">
        {canMentionEveryone && focused ? (
          <span className="text-xs text-cp-porcelain/70">Type @everyone to notify the channel</span>
        ) : (
          <span />
        )}
        {slowModeSeconds != null && slowModeSeconds > 0 && (
          <span className="text-xs text-cp-amber">Slow mode: wait {slowModeSeconds}s</span>
        )}
      </div>
    </div>
  );
}
