import { defineConfig } from 'playwright/test';

/**
 * Cross-system tests: the marketing website (repo dozo-stays-website) talking
 * to this app through /api/v1/website/* and the deep links back into it.
 *
 * Expects both to be running already (see e2e/website/README.md):
 *   APP_URL      default http://localhost:8080  (php artisan serve, seeded demo DB)
 *   WEBSITE_URL  default http://localhost:8443  (website built with VITE_APP_URL=APP_URL)
 *
 *   npx playwright test -c playwright.website.config.ts
 */
export default defineConfig({
    testDir: './e2e/website',
    testMatch: '**/*.website.ts',
    timeout: 120_000,
    expect: { timeout: 20_000 },
    fullyParallel: false,
    workers: 1,
    reporter: [['list']],
    outputDir: process.env.WEBSITE_E2E_OUTPUT ?? 'test-results/website',
    use: {
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        viewport: { width: 1366, height: 900 },
        // Optional: reuse an already-installed Chromium instead of downloading.
        launchOptions: process.env.CHROMIUM_PATH
            ? { executablePath: process.env.CHROMIUM_PATH }
            : {},
    },
});
