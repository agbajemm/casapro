/**
 * Allowlist HTML sanitizer (docs/SECURITY.md Section 7, b7 checklist items 1-4).
 * This is the engine behind the SanitizedHtml component, the ONLY legal
 * dangerouslySetInnerHTML path in the app.
 *
 * Design: strict allowlist, not a blocklist. Parse into an inert document, walk
 * the tree, and rebuild keeping ONLY allowed tags and (for anchors) an http(s)
 * href. Everything else (scripts, event handlers, style, iframes, data/js hrefs)
 * is dropped. Anchors get rel="noopener noreferrer". Server-side sanitization on
 * write is the primary control (SanitizedHtml equivalent in PHP); this is the
 * defense-in-depth render pass.
 *
 * A hardened library (DOMPurify) is requested in docs/DEPS.md; until it is
 * installed this conservative allowlist ships so the build stays green and the
 * single legal path exists.
 */

const ALLOWED_TAGS = new Set([
  'P',
  'BR',
  'B',
  'I',
  'STRONG',
  'EM',
  'UL',
  'OL',
  'LI',
  'A',
  'H3',
  'H4',
]);

function isSafeHref(value: string): boolean {
  const trimmed = value.trim();
  // Reject anything that is not an absolute http(s) URL. This blocks
  // javascript:, data:, vbscript:, and scheme-relative tricks.
  if (/^https?:\/\//i.test(trimmed)) return true;
  return false;
}

function sanitizeNode(node: Node, doc: Document): Node | null {
  if (node.nodeType === Node.TEXT_NODE) {
    return doc.createTextNode(node.textContent ?? '');
  }
  if (node.nodeType !== Node.ELEMENT_NODE) {
    return null;
  }

  const el = node as Element;
  const tag = el.tagName.toUpperCase();
  if (!ALLOWED_TAGS.has(tag)) {
    // Disallowed element: drop the element but keep its sanitized text children.
    const frag = doc.createDocumentFragment();
    el.childNodes.forEach((child) => {
      const clean = sanitizeNode(child, doc);
      if (clean) frag.appendChild(clean);
    });
    return frag;
  }

  const clean = doc.createElement(tag.toLowerCase());
  if (tag === 'A') {
    const href = el.getAttribute('href') ?? '';
    if (isSafeHref(href)) {
      clean.setAttribute('href', href.trim());
      clean.setAttribute('rel', 'noopener noreferrer');
      clean.setAttribute('target', '_blank');
    }
    // No href attribute at all if unsafe: renders as inert text link.
  }

  el.childNodes.forEach((child) => {
    const cleanChild = sanitizeNode(child, doc);
    if (cleanChild) clean.appendChild(cleanChild);
  });
  return clean;
}

export function sanitizeHtml(dirty: string): string {
  if (!dirty) return '';
  if (typeof window === 'undefined' || typeof DOMParser === 'undefined') {
    // SSR / no-DOM fallback: strip every tag, return text only. Never emit raw HTML.
    return dirty.replace(/<[^>]*>/g, '');
  }
  const doc = new DOMParser().parseFromString(`<body>${dirty}</body>`, 'text/html');
  const out = doc.createElement('div');
  doc.body.childNodes.forEach((child) => {
    const clean = sanitizeNode(child, doc);
    if (clean) out.appendChild(clean);
  });
  return out.innerHTML;
}
