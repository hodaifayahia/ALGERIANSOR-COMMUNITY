import { expect, test } from '@playwright/test';

/**
 * Smoke test of the QA environment (QA plan phase 1): the public site answers in the three languages with the
 * right direction, and the sign-in page renders. The role journeys come in phase 3.
 */
const locales = [
    { path: '/', lang: 'ar', dir: 'rtl' },
    { path: '/fr', lang: 'fr', dir: 'ltr' },
    { path: '/en', lang: 'en', dir: 'ltr' },
] as const;

for (const locale of locales) {
    test(`home page in ${locale.lang} is ${locale.dir}`, async ({ page }) => {
        const response = await page.goto(locale.path);

        expect(response?.status()).toBe(200);
        await expect(page.locator('html')).toHaveAttribute('lang', locale.lang);
        await expect(page.locator('html')).toHaveAttribute('dir', locale.dir);
        await expect(page.locator('h1')).toHaveCount(1);
    });
}

test('sign-in page renders', async ({ page }) => {
    const response = await page.goto('/login');

    expect(response?.status()).toBe(200);
    await expect(page.locator('input[type="email"]')).toBeVisible();
    await expect(page.locator('input[type="password"]')).toBeVisible();
});
