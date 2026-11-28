import {test} from '@playwright/test';
import {HYVA_THEME} from './lib/currency-faker';
import {defineCurrencyFakerTests} from './lib/currency-faker-tests';

test.describe('Currency faker (Hyva)', () => {
    defineCurrencyFakerTests(HYVA_THEME);
});
