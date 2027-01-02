import { expect, test } from '@playwright/test';

test.describe('SCOLA core public and auth routes', () => {
    test('login page renders sign-in form without console errors', async ({ page }) => {
        const pageErrors: string[] = [];
        page.on('pageerror', (err) => pageErrors.push(err.message));

        const response = await page.goto('/login');
        expect(response?.status()).toBe(200);
        await expect(page.locator('#app')).toBeAttached();
        await expect(page.getByRole('button', { name: /sign in|log in/i }).first()).toBeVisible();
        expect(pageErrors).toEqual([]);
    });

    test('register page renders registration form cleanly', async ({ page }) => {
        const response = await page.goto('/register');
        expect(response?.status()).toBe(200);
        await expect(page.locator('#app')).toBeAttached();
        await expect(page.locator('input[type="email"]')).toBeVisible();
        await expect(page.locator('input[type="password"]').first()).toBeVisible();
    });

    test('unauthenticated access to protected routes redirects to login', async ({ page }) => {
        await page.goto('/dashboard');
        await expect(page).toHaveURL(/\/login/);
    });

    test('mobile viewport renders home page without horizontal overflow', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/');
        const hasHorizontalOverflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
        expect(hasHorizontalOverflow).toBe(false);
    });
});
