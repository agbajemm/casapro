import { execSync } from 'node:child_process';
import path from 'node:path';
import { expect, test } from '@playwright/test';

/*
 * Q2 web E2E: GO-path specs for the web-reachable golden journeys (PLAYBOOK
 * Section 12). Authenticated Inertia surfaces (console, resident home, gate
 * station) are NOT web-reachable: password login is API-only and issues a
 * Sanctum bearer token, it never establishes a web session, and no GET /login
 * route renders the Auth/Login Inertia page. Those journeys are therefore
 * unreachable from a browser and are logged as REQUESTS/ISSUES, not tested
 * here. This file covers every surface a real browser CAN reach unauthenticated:
 * landing + waitlist, styleguide oracle, public badge verify, public tour page.
 */

const E2E_DIR = path.resolve(__dirname, '..');

/**
 * Compute a live, valid public badge token from the seeded active badge.
 * Tokens are HMAC-signed off a stable token_seed, so this is deterministic
 * for the current seeded DB. Returns null (test skips) if it cannot be fetched
 * so the suite stays green on machines without a seeded DB.
 */
function liveBadgeToken(): string | null {
  try {
    const code =
      "$b=\\App\\Modules\\Badge\\Models\\Badge::where('status','active')->whereNotNull('token_seed')->first(); echo $b ? app(\\App\\Modules\\Badge\\Services\\BadgeTokenService::class)->tokenFor($b) : '';";
    const out = execSync(`php ../artisan tinker --execute="${code}"`, {
      cwd: E2E_DIR,
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'ignore'],
    });
    const m = out.match(/bdg_[a-f0-9]+/);
    return m ? m[0] : null;
  } catch {
    return null;
  }
}

/* ------------------------------------------------- Journey: landing + leads --- */

test.describe('Landing (marketing) and waitlist to leads', () => {
  test('hero renders the thesis headline and the waitlist CTA', async ({ page }) => {
    await page.goto('/');
    const h1 = page.locator('h1').first();
    await expect(h1).toBeVisible();
    await expect(h1).toContainText(/service charge/i);
    // Two "Request early access" CTAs (hero + header ghost); at least one visible.
    await expect(page.getByRole('link', { name: /request (early )?access/i }).first()).toBeVisible();
  });

  // KNOWN DEFECT WEB-Q2-001 (S2): the POST succeeds (201, lead saved) but the
  // component never renders its success state and the form resets. This test is
  // intentionally left asserting the correct behaviour so it fails until fixed.
  test('waitlist submit reaches the leads endpoint and shows the success state', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('link', { name: /request early access/i }).first().click();

    const form = page.locator('form');
    await form.locator('input[name="name"]').fill('QA Journey Lead');
    await form.locator('input[name="company"]').fill('Harbor QA Estate');
    await form.locator('input[name="email"]').fill(`qa-journey-${Date.now()}@example.test`);
    await form.locator('input[name="unit_count"]').fill('120');

    // Intercept the POST so we assert the lead actually hit /api/v1/leads and 2xx'd.
    const [response] = await Promise.all([
      page.waitForResponse((r) => r.url().includes('/api/v1/leads') && r.request().method() === 'POST'),
      page.getByRole('button', { name: /request early access/i }).click(),
    ]);
    expect(response.status()).toBeGreaterThanOrEqual(200);
    expect(response.status()).toBeLessThan(300);

    // Success UI, and per b7 checklist 18 the submitted PII is never echoed back.
    await expect(page.getByText(/you are on the list/i)).toBeVisible();
    await expect(page.getByText('QA Journey Lead')).toHaveCount(0);
  });

  test('leads endpoint accepts a valid payload and silently swallows a honeypot bot', async ({ request }) => {
    const good = await request.post('/api/v1/leads', {
      headers: { Accept: 'application/json' },
      data: { name: 'Direct QA', company: 'QA', email: `direct-${Date.now()}@x.test`, role: 'exco', unit_count: 10, website: '' },
    });
    expect(good.status()).toBe(201);

    // Honeypot filled: bot path. Server responds 2xx but drops the record; must
    // never 500 or leak that it was filtered.
    const bot = await request.post('/api/v1/leads', {
      headers: { Accept: 'application/json' },
      data: { name: 'Bot', company: 'Bot', email: `bot-${Date.now()}@x.test`, role: 'exco', website: 'http://spam.example' },
    });
    expect(bot.ok()).toBeTruthy();
  });
});

/* ---------------------------------------------- Journey: styleguide oracle --- */

test.describe('Styleguide design-system oracle', () => {
  // Every primitive section the design system publishes (PLAYBOOK gate: the
  // styleguide renders every primitive). Ids read from Marketing/Styleguide.
  const SECTIONS = [
    'glass',
    'buttons',
    'money',
    'status',
    'table',
    'forms',
    'overlays',
    'credentials',
    'deliveries',
    'gatecode',
    'messaging',
    'richtext',
    'empty',
    'timeline',
    'motion',
  ];

  test('renders every primitive section', async ({ page }) => {
    await page.goto('/styleguide');
    await expect(page.locator('h1, h2').first()).toBeVisible();
    for (const id of SECTIONS) {
      await expect(page.locator(`#${id}`), `section #${id} should render`).toBeAttached();
      await expect(page.locator(`#${id} h2`).first(), `section #${id} heading`).toBeVisible();
    }
  });

  test('renders the credential primitives (badge, QR, WiFi) and the gate-code mint', async ({ page }) => {
    await page.goto('/styleguide');
    // Credentials section holds BadgeCard, QrCard, WifiCard.
    await expect(page.locator('#credentials')).toBeVisible();
    // WiFi reveal-on-hold card renders the seeded guest SSID. The SSID string
    // also appears inside the card's instructions block, so scope to the SSID
    // <p> (font-mono) and take the first match to avoid a strict-mode ambiguity.
    await expect(
      page.locator('#credentials p.font-mono', { hasText: 'HarbourPoint_Guest' }).first(),
    ).toBeVisible();
    // Gate-code mint: six digit tiles.
    await page.locator('#gatecode').getByRole('button', { name: /mint a code/i }).click();
    await expect(page.locator('#gatecode .font-mono')).toHaveCount(6);
  });
});

/* -------------------------------------------- Journey: public badge verify --- */

test.describe('Public badge verification /v/{token}', () => {
  test('a bad token renders the designed NOT-ACTIVE page and returns HTTP 404', async ({ page }) => {
    const resp = await page.goto('/v/not-a-real-badge-token');
    expect(resp?.status()).toBe(404);
    // The INVALID verdict is color-flooded: chip word + human sentence.
    await expect(page.getByText(/not active/i)).toBeVisible();
    await expect(page.getByText(/this badge is not valid/i)).toBeVisible();
    // No private data leaks on an invalid verdict.
    await expect(page.getByText(/verified badge/i)).toHaveCount(0);
  });

  test('the .json verify endpoint 404s a bad token with the public subset only', async ({ request }) => {
    const resp = await request.get('/v/not-a-real-badge-token.json');
    expect(resp.status()).toBe(404);
    const body = await resp.json();
    expect(body.data.status).toBe('INVALID');
    // The invalid subset must not carry a name or estate.
    expect(body.data.first_name ?? null).toBeNull();
  });

  test('a valid seeded token shows the ACTIVE verdict with first name and estate', async ({ page }) => {
    const token = liveBadgeToken();
    test.skip(token === null, 'Could not derive a live badge token (no seeded DB on this host).');
    const resp = await page.goto(`/v/${token}`);
    expect(resp?.status()).toBe(200);
    await expect(page.getByText(/^active$/i).first()).toBeVisible();
    await expect(page.getByText(/verified badge/i)).toBeVisible();
    await expect(page.getByText(/harbor point/i)).toBeVisible();
  });
});

/* ---------------------------------------------- Journey: public tour page --- */

test.describe('Public estate tour page /tour/{slug}', () => {
  test('a published estate renders the tour page with amenities and a booking CTA', async ({ page }) => {
    const resp = await page.goto('/tour/harbor-point');
    expect(resp?.status()).toBe(200);
    await expect(page.getByRole('heading', { level: 1, name: /harbor point/i })).toBeVisible();
    await expect(page.getByRole('heading', { name: /book a viewing/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /request a tour/i })).toBeVisible();
  });

  test('an unknown slug 404s (no tour-page enumeration)', async ({ request }) => {
    const resp = await request.get('/tour/definitely-not-an-estate');
    expect(resp.status()).toBe(404);
  });
});
