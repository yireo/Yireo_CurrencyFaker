import {expect, Page, test} from '@playwright/test';

export const LUMA_THEME = 'Magento/luma';
export const HYVA_THEME = 'Hyva/default-csp';

export const PRODUCT = {
    sku: 'currencyfaker-product',
    name: 'CurrencyFaker Product',
    url_key: 'currencyfaker-product',
    price: 10,
    qty: 100,
};

export const ADMIN_USER = {
    username: 'currencyfaker_admin',
    password: process.env.CURRENCYFAKER_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: 'currencyfaker_admin@example.com',
    firstname: 'Currency',
    lastname: 'Faker',
    resources: [
        'Magento_Backend::admin',
        'Magento_Backend::stores',
        'Magento_CurrencySymbol::system_currency',
        'Magento_CurrencySymbol::currency_rates',
        'Magento_Backend::stores_settings',
        'Magento_Config::config',
        'Magento_Config::currency',
    ],
};

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configure(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {
            config: JSON.stringify({
                theme,
                product: PRODUCT,
                adminUser: [ADMIN_USER],
                config: {
                    'admin/security/use_form_key': 0,
                    'currency/options/base': 'USD',
                    'currency/options/default': 'USD',
                    'currency/options/allow': 'USD,EUR',
                },
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
    expect(data.result?.product?.errors ?? [], 'Product could not be created').toEqual([]);

    const adminUserErrors = (data.result?.adminUser ?? []).flatMap((result: any) => result.errors ?? []);
    expect(adminUserErrors, 'Admin user could not be created').toEqual([]);
}

export async function loginAsAdmin(page: Page) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(ADMIN_USER.username);
    await page.locator('#login').fill(ADMIN_USER.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

export async function openCurrencyRates(page: Page) {
    await loginAsAdmin(page);
    await page.goto(`/${adminPath()}/admin/system_currency/`);
    await expect(page.locator('select[name="rate_services"]')).toBeVisible();
}

export function rateField(page: Page, currencyFrom: string, currencyTo: string) {
    return page.locator(`input[name="rate[${currencyFrom}][${currencyTo}]"]`);
}

export const BLOCKED_MESSAGE = 'Yireo_CurrencyFaker only generates fake currency rates in developer mode.';

/**
 * Import rates with the "Yireo Faker" service, without saving them yet
 */
export async function importFakeRates(page: Page): Promise<{rate: number, blocked: boolean}> {
    await openCurrencyRates(page);
    await page.locator('select[name="rate_services"]').selectOption({label: 'Yireo Faker'});
    await page.getByRole('button', {name: 'Import', exact: true}).click();

    await expect(page.getByText('Click "Save" to apply the rates we found.')).toBeVisible();
    const blocked = await page.getByText(BLOCKED_MESSAGE).count() > 0;

    return {rate: parseFloat(await rateField(page, 'USD', 'EUR').inputValue()), blocked};
}

/**
 * Fake rates are refused outside developer mode (unless allowed in app/etc/env.php), so skip tests that need them
 */
export function skipWhenBlocked(blocked: boolean) {
    test.skip(blocked, 'Fake rates are refused, because Magento is not in developer mode');
}

/**
 * Import fake rates and save them, returning the saved USD to EUR rate
 */
export async function saveFakeRates(page: Page): Promise<number> {
    const {rate, blocked} = await importFakeRates(page);
    skipWhenBlocked(blocked);

    await page.waitForLoadState('networkidle');
    await page.getByRole('button', {name: 'Save Currency Rates'}).click();
    await expect(page.getByText('All valid rates have been saved.')).toBeVisible();

    return rate;
}

export function expectRateInRange(rate: number) {
    expect(rate, 'Fake rate').toBeGreaterThanOrEqual(0.5);
    expect(rate, 'Fake rate').toBeLessThanOrEqual(1.5);
}

/**
 * Open the product page with a unique query string, so that no page from the full page cache is used
 */
export async function openProductPage(page: Page) {
    const response = await page.goto(`/${PRODUCT.url_key}.html?currency_faker=${Date.now()}`);
    expect(response?.status(), 'Product page status').toBe(200);
}

export async function switchCurrency(page: Page, theme: string, label: string) {
    await page.waitForLoadState('networkidle');

    const switcher = theme === HYVA_THEME
        ? page.locator('[x-data="initCurrencySwitcher"]')
        : page.locator('#switcher-currency');
    const trigger = theme === HYVA_THEME
        ? switcher.locator('button[aria-haspopup="true"]')
        : switcher.locator('#switcher-currency-trigger');

    await trigger.click();
    await switcher.getByRole('link', {name: label}).click();
    await expect(trigger, 'Current currency').toContainText(label);
}

export function formatEuro(amount: number): string {
    return '€' + amount.toFixed(2);
}
