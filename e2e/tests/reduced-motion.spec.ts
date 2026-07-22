import { expect, test } from '@playwright/test';

/*
 * Q2 reduced-motion spec (PLAYBOOK Section 8: prefers-reduced-motion collapses
 * animation to opacity fades and stops loops). The signature transform loop we
 * assert against is the BadgeCard liveness shimmer on the styleguide credentials
 * section: a motion element that animates `x` (translateX) infinitely
 * (design/motion presets: badgeLiveness). Under reduced motion the design system
 * removes it entirely (BadgeCard: showLiveness = !reduced && ...), so its
 * presence/absence is a deterministic, timing-free signal that transform motion
 * is gone. We prove both entry points: the OS media query and the in-app toggle.
 */

// The liveness shimmer is the only element carrying this gradient class.
const SHIMMER = '#credentials [class*="via-white/70"]';

test.describe('OS prefers-reduced-motion: reduce', () => {
  test.use({ reducedMotion: 'reduce' });

  test('the badge liveness transform loop is suppressed', async ({ page }) => {
    await page.goto('/styleguide');
    await expect(page.locator('#credentials')).toBeVisible();
    await expect(page.locator(SHIMMER), 'the transform-animating liveness shimmer must not render').toHaveCount(0);
  });

  test('gate-code digits appear at once with no transform animation', async ({ page }) => {
    await page.goto('/styleguide');
    await page.locator('#gatecode').getByRole('button', { name: /mint a code/i }).click();
    const digits = page.locator('#gatecode .font-mono');
    await expect(digits).toHaveCount(6);
    // Reduced motion: the full code is shown instantly (opacity 1) and the scale
    // transform in the gateCodeDigit preset is collapsed (no matrix applied).
    for (let i = 0; i < 6; i++) {
      const digit = digits.nth(i);
      const { opacity, transform } = await digit.evaluate((el) => {
        const s = getComputedStyle(el as HTMLElement);
        return { opacity: s.opacity, transform: s.transform };
      });
      expect(opacity).toBe('1');
      expect(['none', 'matrix(1, 0, 0, 1, 0, 0)']).toContain(transform);
    }
  });
});

test.describe('in-app Reduce motion toggle', () => {
  test('toggling Reduce motion sets the root attribute and removes the transform loop', async ({ page }) => {
    await page.goto('/styleguide');
    // Normal motion (no OS preference): the liveness shimmer is present and looping.
    await expect(page.locator(SHIMMER)).toHaveCount(1);

    await page.getByRole('checkbox', { name: /reduce motion/i }).check();

    await expect(page.locator('html')).toHaveAttribute('data-reduce-motion', 'true');
    await expect(page.locator(SHIMMER), 'the transform loop must disappear once reduced motion is on').toHaveCount(0);
  });
});
