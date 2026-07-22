import { expect, test } from '@playwright/test';

/*
 * Q2 security-header spec (also satisfies b7 checklist item 20). Asserts the
 * SECURITY.md 1.3 header set on representative web surfaces. Coordinated with
 * Q4 (pentest owns the deep verification: per-request nonce uniqueness,
 * frame-ancestors enforcement, CORS allowlist, no unsafe-inline). This spec is
 * the e2e smoke-level gate that the mandated headers are present on every
 * surface class: marketing, design oracle, public tour (which carries the
 * scoped frame-src embed exception), and public badge verify.
 *
 * HSTS is asserted production-only (SECURITY.md notes it is skipped on local
 * http), so it is not required here.
 */

const SURFACES = ['/', '/styleguide', '/tour/harbor-point', '/v/not-a-real-badge-token'];

// Header name (lowercased) -> matcher for its value.
const REQUIRED: Record<string, RegExp> = {
  'content-security-policy': /default-src 'self'/i,
  'x-content-type-options': /nosniff/i,
  'referrer-policy': /strict-origin-when-cross-origin/i,
  'permissions-policy': /camera=/i,
  'x-frame-options': /DENY/i,
  'cross-origin-opener-policy': /same-origin/i,
  'cross-origin-resource-policy': /same-site/i,
};

for (const surface of SURFACES) {
  test(`security headers present on ${surface}`, async ({ request }) => {
    const resp = await request.get(surface);
    const headers = resp.headers();
    const missing: string[] = [];
    for (const [name, matcher] of Object.entries(REQUIRED)) {
      const value = headers[name];
      if (value === undefined || !matcher.test(value)) {
        missing.push(`${name}${value === undefined ? ' (absent)' : ` (=${value})`}`);
      }
    }
    expect(missing, `Missing/incorrect security headers on ${surface}: ${missing.join('; ')}`).toEqual([]);
  });
}

test('CSP forbids unsafe-inline and unsafe-eval in script-src', async ({ request }) => {
  const resp = await request.get('/');
  const csp = resp.headers()['content-security-policy'] ?? '';
  expect(csp, 'CSP header must be present').not.toBe('');
  // script-src is the XSS-relevant directive and must stay strict (nonce, no
  // unsafe-inline/eval). style-src intentionally allows unsafe-inline for
  // framer-motion/React inline styles (DECISIONS.md 2026-07-22), so scope the
  // assertion to script-src rather than the whole policy string.
  const scriptSrc = (csp.split(';').find((d) => d.trim().startsWith('script-src')) ?? '').toLowerCase();
  expect(scriptSrc, 'script-src directive must be present').not.toBe('');
  expect(scriptSrc).not.toMatch(/unsafe-inline/);
  expect(scriptSrc).not.toMatch(/unsafe-eval/);
  expect(scriptSrc).toMatch(/'nonce-/);
  expect(csp).toMatch(/frame-ancestors 'none'/i);
});

test('the SanitizedHtml rich-text renderer neutralises an injected script (b7 item 20)', async ({ page }) => {
  let alertFired = false;
  page.on('dialog', async (d) => {
    alertFired = true;
    await d.dismiss();
  });
  await page.goto('/styleguide');
  // The styleguide SanitizedHtml demo embeds <script>alert(1)</script> and a
  // javascript: link. Both must render inert: no dialog, no live script node.
  await expect(page.locator('#richtext')).toBeVisible();
  await page.waitForTimeout(300);
  expect(alertFired, 'an alert() dialog must never fire from rich-text content').toBe(false);
  const liveScripts = await page.locator('#richtext script').count();
  expect(liveScripts, 'no <script> node may survive inside sanitized rich text').toBe(0);
});
