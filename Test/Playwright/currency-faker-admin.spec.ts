import {expect, test} from '@playwright/test';
import {
    adminPath,
    BLOCKED_MESSAGE,
    configure,
    expectRateInRange,
    importFakeRates,
    loginAsAdmin,
    LUMA_THEME,
    openCurrencyRates,
    rateField,
    saveFakeRates,
    skipWhenBlocked,
} from './lib/currency-faker';

test.describe('Currency faker (admin)', () => {
    test.beforeEach(async ({page}) => {
        await configure(page, LUMA_THEME);
    });

    test('"Yireo Faker" is offered as import service', async ({page}) => {
        await openCurrencyRates(page);

        await expect(page.locator('select[name="rate_services"] option', {hasText: 'Yireo Faker'})).toHaveCount(1);
    });

    test('importing fills in fake rates without saving them', async ({page}) => {
        const savedRate = await saveFakeRates(page);
        const {rate: importedRate, blocked} = await importFakeRates(page);
        skipWhenBlocked(blocked);
        expectRateInRange(importedRate);

        await openCurrencyRates(page);
        expect(parseFloat(await rateField(page, 'USD', 'EUR').inputValue())).toBeCloseTo(savedRate, 3);
    });

    test('saving stores the fake rates', async ({page}) => {
        const rate = await saveFakeRates(page);
        expectRateInRange(rate);

        await openCurrencyRates(page);
        expect(parseFloat(await rateField(page, 'USD', 'EUR').inputValue())).toBeCloseTo(rate, 3);
    });

    test('importing outside developer mode is refused with a warning', async ({page}) => {
        await openCurrencyRates(page);
        const rateBefore = await rateField(page, 'USD', 'EUR').inputValue();

        const {blocked} = await importFakeRates(page);
        test.skip(!blocked, 'Fake rates are allowed, because Magento is in developer mode or allow_production is set');

        await expect(page.locator('.message-warning', {hasText: BLOCKED_MESSAGE})).toBeVisible();
        await expect(page.locator('.message-success')).toHaveCount(0);
        await expect(rateField(page, 'USD', 'EUR')).toHaveValue(rateBefore);
    });

    test('"Yireo Faker" is offered for the scheduled import', async ({page}) => {
        await loginAsAdmin(page);
        await page.goto(`/${adminPath()}/admin/system_config/edit/section/currency/`);

        await expect(page.locator('#currency_import_service option', {hasText: 'Yireo Faker'})).toHaveCount(1);
    });
});
