import {expect, test} from '@playwright/test';
import {
    configure,
    expectRateInRange,
    formatEuro,
    openProductPage,
    PRODUCT,
    saveFakeRates,
    switchCurrency,
} from './currency-faker';

/**
 * Shared test cases for Luma and Hyva: fake rates saved in the admin are used on the storefront
 */
export function defineCurrencyFakerTests(theme: string) {
    test('the product price is converted with the saved fake rate', async ({page}) => {
        await configure(page, theme);
        const rate = await saveFakeRates(page);
        expectRateInRange(rate);

        await openProductPage(page);
        await switchCurrency(page, theme, 'EUR - Euro');

        await openProductPage(page);
        const expectedPrice = formatEuro(PRODUCT.price * rate);
        await expect(page.getByText(expectedPrice).first(), `Price ${expectedPrice}`).toBeVisible();
    });

    test('importing again gives a new fake rate within range', async ({page}) => {
        await configure(page, theme);
        const rates = [await saveFakeRates(page), await saveFakeRates(page), await saveFakeRates(page)];

        rates.forEach(expectRateInRange);
        expect(new Set(rates).size, `Rates ${rates.join(', ')} are all the same`).toBeGreaterThan(1);
    });
}
