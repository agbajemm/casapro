import { expect, test } from '@playwright/test';

test('app root renders the CasaPro landing surface', async ({ page }) => {
    await page.goto('/');
    await expect(page).toHaveTitle(/CasaPro OS/);
    await expect(page.getByRole('heading', { name: /your estate, expertly run/i })).toBeVisible();
});

test('health endpoint responds', async ({ request }) => {
    const response = await request.get('/up');
    expect(response.ok()).toBeTruthy();
});
