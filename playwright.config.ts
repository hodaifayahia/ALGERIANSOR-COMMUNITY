import { defineConfig, devices } from '@playwright/test';

/**
 * End-to-end tests against the QA environment (docs/qa/README.md): start it with `bash scripts/qa/up.sh`, then
 * `composer qa -- e2e` (or `npx playwright test` with the browser libraries, see scripts/qa/env.sh).
 * Viewports from the QA plan: desktop 1440, tablet 768, mobile 360; Chromium and Firefox; Arabic first.
 */
export default defineConfig({
    testDir: './tests/e2e',
    outputDir: './storage/qa/playwright-results',
    fullyParallel: false,
    workers: 2,
    retries: 0,
    reporter: [['list'], ['html', { outputFolder: './storage/qa/playwright-report', open: 'never' }]],
    use: {
        baseURL: process.env.QA_URL ?? 'http://127.0.0.1:8010',
        locale: 'ar-DZ',
        timezoneId: 'Africa/Algiers',
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
    projects: [
        // `channel: 'chromium'` runs headless tests on the full Chromium build (scripts/qa/install-tools.sh).
        { name: 'chromium-desktop', use: { ...devices['Desktop Chrome'], channel: 'chromium', viewport: { width: 1440, height: 900 } } },
        { name: 'firefox-desktop', use: { ...devices['Desktop Firefox'], viewport: { width: 1440, height: 900 } } },
        { name: 'chromium-tablet', use: { ...devices['Desktop Chrome'], channel: 'chromium', viewport: { width: 768, height: 1024 }, hasTouch: true } },
        { name: 'chromium-mobile', use: { ...devices['Pixel 5'], channel: 'chromium', viewport: { width: 360, height: 740 } } },
    ],
});
