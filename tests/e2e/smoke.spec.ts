import { expect, test } from '@playwright/test';

test('home page renders Inertia React root without uncaught errors', async ({ page, baseURL }) => {
    const pageErrors: string[] = [];
    const consoleErrors: string[] = [];
    const failedResponses: string[] = [];
    const origin = baseURL ? new URL(baseURL).origin : 'http://127.0.0.1:8000';

    page.on('pageerror', (err) => pageErrors.push(err.message));
    page.on('console', (msg) => {
        if (msg.type() === 'error') {
            consoleErrors.push(msg.text());
        }
    });
    page.on('response', (res) => {
        if (new URL(res.url()).origin === origin && res.status() >= 400) {
            failedResponses.push(`${res.status()} ${res.url()}`);
        }
    });

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);
    await expect(page.locator('#app')).toBeAttached();
    await expect(page.getByRole('heading', { name: 'Academic Group Work, Structured & Private' })).toBeVisible();
    expect(pageErrors).toEqual([]);
    expect(consoleErrors).toEqual([]);
    expect(failedResponses).toEqual([]);
});
