import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests',
    // The app under test is served by a single-threaded `php artisan serve`
    // (see docs/qa/REQUESTS.md): parallel workers hammer it into request-context
    // timeouts. One worker keeps the deterministic web lane green. Raise this
    // only against a concurrent server (php-fpm / octane).
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [['list']],
    use: {
        baseURL: 'http://127.0.0.1:8000',
        trace: 'on-first-retry',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
    webServer: {
        command: 'php ../artisan serve --host=127.0.0.1 --port=8000',
        url: 'http://127.0.0.1:8000/up',
        reuseExistingServer: true,
        timeout: 60_000,
    },
});
