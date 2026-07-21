import { expect, test } from '@playwright/test';

test('app root renders the CasaPro landing surface', async ({ page }) => {
    await page.goto('/');
    await expect(page).toHaveTitle(/CasaPro OS/);
    // Stable landmarks that survive copy iterations: the hero h1 exists and the
    // waitlist form is reachable.
    await expect(page.locator('h1').first()).toBeVisible();
    await expect(page.getByRole('button', { name: /waitlist|join|request/i }).first()).toBeVisible();
});

test('styleguide oracle renders', async ({ page }) => {
    await page.goto('/styleguide');
    await expect(page.locator('h1, h2').first()).toBeVisible();
});

test('health endpoint responds', async ({ request }) => {
    const response = await request.get('/up');
    expect(response.ok()).toBeTruthy();
});

test('public badge verification handles an invalid token', async ({ request }) => {
    const response = await request.get('/v/invalid-token-for-smoke');
    expect(response.status()).toBe(404);
});
