import {test} from '@playwright/test';
import {LUMA_THEME} from './lib/currency-faker';
import {defineCurrencyFakerTests} from './lib/currency-faker-tests';

test.describe('Currency faker (Luma)', () => {
    defineCurrencyFakerTests(LUMA_THEME);
});
