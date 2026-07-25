import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

/*
 * Q2 accessibility audit. Runs axe-core over the two public surfaces that carry
 * the real dusk-emerald gradient and the full design system: /styleguide (every
 * primitive over the brightest glass zone, the worst case for text-on-glass
 * contrast) and / (the marketing landing). The PLAYBOOK accessibility floor
 * (Section 8) is AA over the REAL gradient, so we do not stub the background.
 *
 * Gate: zero violations at impact serious or critical. Any violation is a real
 * defect and is printed with its axe rule id so it can be filed against the
 * owning module in docs/qa/ISSUES.md.
 */

const BLOCKING = new Set(['serious', 'critical']);

async function audit(page: import('@playwright/test').Page, url: string) {
  await page.goto(url);
  // Let ambient/entrance motion settle so contrast is measured on final paint.
  await page.waitForTimeout(500);
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
    .analyze();

  const blocking = results.violations.filter((v) => BLOCKING.has(v.impact ?? ''));
  if (blocking.length > 0) {
    const report = blocking
      .map(
        (v) =>
          `  [${v.impact}] ${v.id}: ${v.help}\n    nodes: ${v.nodes
            .slice(0, 4)
            .map((n) => n.target.join(' '))
            .join(' | ')}\n    ${v.helpUrl}`,
      )
      .join('\n');
    // Surfaced in the Playwright report and console for the ISSUES.md entry.
    console.log(`\naxe serious/critical violations on ${url}:\n${report}\n`);
  }
  return blocking;
}

test('landing (/) has no serious or critical a11y violations over the gradient', async ({ page }) => {
  const blocking = await audit(page, '/');
  expect(
    blocking,
    `axe found ${blocking.length} serious/critical violation(s): ${blocking.map((v) => v.id).join(', ')}`,
  ).toEqual([]);
});

// KNOWN DEFECTS WEB-Q2-002 (S2 color-contrast, 21 nodes) and WEB-Q2-003 (S3
// svg-img-alt, 2 QR SVGs). Left asserting zero serious/critical so it fails
// until the design-system primitives are remediated.
test('styleguide (/styleguide) has no serious or critical a11y violations over the gradient', async ({ page }) => {
  const blocking = await audit(page, '/styleguide');
  expect(
    blocking,
    `axe found ${blocking.length} serious/critical violation(s): ${blocking.map((v) => v.id).join(', ')}`,
  ).toEqual([]);
});
