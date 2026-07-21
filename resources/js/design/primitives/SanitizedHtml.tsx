import { useMemo, type ElementType } from 'react';
import { cn } from '../lib/cn';
import { sanitizeHtml } from '../lib/sanitize';

export interface SanitizedHtmlProps {
  /** Trusted-after-sanitization rich text (WiFi instructions, house rules, handbook, etc.). */
  html: string;
  as?: ElementType;
  className?: string;
}

/**
 * The ONLY legal dangerouslySetInnerHTML in the app (docs/SECURITY.md Section 7,
 * b7 checklist 1-4). Every rich-text field renders through here. The allowlist
 * sanitizer strips scripts, event handlers, style, and non-http(s) hrefs, and adds
 * rel="noopener noreferrer" to links. A repo grep gate fails on any other
 * dangerouslySetInnerHTML occurrence.
 */
export function SanitizedHtml({ html, as, className }: SanitizedHtmlProps) {
  const Component = (as ?? 'div') as ElementType;
  const clean = useMemo(() => sanitizeHtml(html), [html]);
  return (
    <Component
      className={cn('cp-richtext space-y-2 text-cp-porcelain/90 [&_a]:text-cp-gold-soft [&_a]:underline', className)}
      dangerouslySetInnerHTML={{ __html: clean }}
    />
  );
}
