import { expect, test } from '@playwright/test';

test('home page renders Inertia React root without uncaught errors', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (err) => errors.push(err.message));

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);
    await expect(page.locator('#app')).toBeAttached();
    expect(errors).toEqual([]);
});
