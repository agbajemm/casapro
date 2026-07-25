import { expect, test } from '@playwright/test';

/*
 * Q2 reduced-motion spec (PLAYBOOK Section 8: prefers-reduced-motion collapses
 * transform animation to opacity fades and stops loops). The signature transform
 * loop we assert against is the BadgeCard liveness shimmer on the styleguide
 * credentials section: a motion element that animates `x` (translateX) infinitely
 * (design/motion presets: badgeLiveness). Under reduced motion the design system
 * removes it entirely (BadgeCard: showLiveness = !reduced && ...), so its
 * presence/absence is a deterministic, timing-free signal that transform motion
 * is gone. We prove both entry points: the OS media query and the in-app toggle.
 *
 * Note: we drive the OS preference with page.emulateMedia() rather than the
 * `reducedMotion` test-option, which did not propagate to window.matchMedia in
 * this Playwright/browser build (verified: matchMedia stayed false under the
 * context option, true under emulateMedia).
 */

// The liveness shimmer is the only element carrying this gradient class.
const SHIMMER = '#credentials [class*="via-white/70"]';

test.describe('OS prefers-reduced-motion: reduce', () => {
  test.beforeEach(async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
  });

  test('window.matchMedia reflects the reduced-motion preference', async ({ page }) => {
    await page.goto('/styleguide');
    const matches = await page.evaluate(() => window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    expect(matches).toBe(true);
  });

  test('the badge liveness transform loop is suppressed', async ({ page }) => {
    await page.goto('/styleguide');
    await expect(page.locator('#credentials')).toBeVisible();
    await expect(page.locator(SHIMMER), 'the transform-animating liveness shimmer must not render').toHaveCount(0);
  });

  test('gate-code digits have no transform animation (scale collapsed to identity)', async ({ page }) => {
    await page.goto('/styleguide');
    await page.locator('#gatecode').getByRole('button', { name: /mint a code/i }).click();
    const digits = page.locator('#gatecode .font-mono');
    await expect(digits).toHaveCount(6);
    // Reduced motion keeps opacity fades but collapses the scale transform: every
    // digit resolves to an identity (no) transform. Opacity itself may still fade
    // (that is the permitted reduced-motion behaviour), so we assert on transform.
    const transforms = await digits.evaluateAll((els) => els.map((e) => getComputedStyle(e as HTMLElement).transform));
    for (const t of transforms) {
      expect(['none', 'matrix(1, 0, 0, 1, 0, 0)']).toContain(t);
    }
  });
});

test.describe('in-app Reduce motion toggle', () => {
  test('toggling Reduce motion sets the root attribute and removes the transform loop', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/styleguide');
    // Normal motion (no OS preference): the liveness shimmer is present and looping.
    await expect(page.locator(SHIMMER)).toHaveCount(1);

    await page.getByRole('checkbox', { name: /reduce motion/i }).check();

    await expect(page.locator('html')).toHaveAttribute('data-reduce-motion', 'true');
    await expect(page.locator(SHIMMER), 'the transform loop must disappear once reduced motion is on').toHaveCount(0);
  });
});
