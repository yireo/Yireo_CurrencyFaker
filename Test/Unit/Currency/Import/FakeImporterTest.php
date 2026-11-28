<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Unit\Currency\Import;

use Magento\Directory\Model\Currency;
use Magento\Directory\Model\CurrencyFactory;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\State;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\CurrencyFaker\Currency\Import\FakeImporter;

class FakeImporterTest extends TestCase
{
    public function testFetchRatesInDeveloperMode(): void
    {
        $importer = $this->getImporter(State::MODE_DEVELOPER, null);
        $rates = $importer->fetchRates();

        $this->assertSame(['EUR', 'USD'], array_keys($rates));
        $this->assertSame(1, $rates['EUR']['EUR']);
        $this->assertSame(1, $rates['USD']['USD']);
        $this->assertGreaterThanOrEqual(0.5, $rates['EUR']['USD']);
        $this->assertLessThanOrEqual(1.5, $rates['EUR']['USD']);
        $this->assertSame([], $importer->getMessages());
    }

    public function testFetchRatesAreRandomFloatsWithinRange(): void
    {
        $importer = $this->getImporter(State::MODE_DEVELOPER, null);

        for ($i = 0; $i < 200; $i++) {
            $rate = $importer->fetchRates()['EUR']['USD'];
            $this->assertIsFloat($rate);
            $this->assertGreaterThanOrEqual(0.5, $rate);
            $this->assertLessThanOrEqual(1.5, $rate);
            $this->assertSame(round($rate, 3), $rate);
        }
    }

    public function testFetchRatesBuildsFullMatrix(): void
    {
        $importer = $this->getImporter(State::MODE_DEVELOPER, null, ['USD', 'EUR', 'GBP'], ['USD', 'EUR']);
        $rates = $importer->fetchRates();

        $this->assertSame(['USD', 'EUR'], array_keys($rates));
        $this->assertSame(['EUR', 'GBP', 'USD'], array_keys($rates['USD']));
        $this->assertSame(['EUR', 'GBP', 'USD'], array_keys($rates['EUR']));
        $this->assertSame(1, $rates['USD']['USD']);
        $this->assertSame(1, $rates['EUR']['EUR']);
    }

    public function testFetchRatesBlockedInProductionMode(): void
    {
        $importer = $this->getImporter(State::MODE_PRODUCTION, null);

        $this->assertSame([], $importer->fetchRates());
        $this->assertCount(1, $importer->getMessages());
    }

    public function testFetchRatesBlockedInDefaultMode(): void
    {
        $importer = $this->getImporter(State::MODE_DEFAULT, false);

        $this->assertSame([], $importer->fetchRates());
        $this->assertCount(1, $importer->getMessages());
    }

    public function testBlockedMessageMentionsConfigPath(): void
    {
        $importer = $this->getImporter(State::MODE_PRODUCTION, null);
        $importer->fetchRates();

        $message = $importer->getMessages()[0];
        $this->assertStringContainsString(FakeImporter::CONFIG_PATH_ALLOW_PRODUCTION, $message);
        $this->assertStringContainsString('developer mode', $message);
    }

    public function testFetchRatesAllowedInProductionModeWithFlag(): void
    {
        $importer = $this->getImporter(State::MODE_PRODUCTION, true);

        $this->assertCount(2, $importer->fetchRates());
        $this->assertSame([], $importer->getMessages());
    }

    #[DataProvider('getAllowProductionValues')]
    public function testAllowProductionFlagValues(mixed $allowProduction, bool $expectAllowed): void
    {
        $importer = $this->getImporter(State::MODE_PRODUCTION, $allowProduction);
        $rates = $importer->fetchRates();

        $this->assertSame($expectAllowed, $rates !== []);
        $this->assertCount($expectAllowed ? 0 : 1, $importer->getMessages());
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function getAllowProductionValues(): array
    {
        return [
            'true' => [true, true],
            'integer 1' => [1, true],
            'string 1' => ['1', true],
            'false' => [false, false],
            'integer 0' => [0, false],
            'string 0' => ['0', false],
            'empty string' => ['', false],
            'string false' => ['false', false],
            'string no' => ['no', false],
            'null' => [null, false],
        ];
    }

    public function testDeploymentConfigIsNotReadInDeveloperMode(): void
    {
        $deploymentConfig = $this->createMock(DeploymentConfig::class);
        $deploymentConfig->expects($this->never())->method('get');

        $importer = new FakeImporter(
            $this->getCurrencyFactory($this->getCurrency(['EUR', 'USD'], ['EUR', 'USD'])),
            $this->getState(State::MODE_DEVELOPER),
            $deploymentConfig
        );

        $this->assertCount(2, $importer->fetchRates());
    }

    public function testImportRatesSavesRatesPerBaseCurrency(): void
    {
        $currency = $this->getCurrency(['EUR', 'USD'], ['EUR', 'USD']);
        $savedIds = [];
        $currency->expects($this->exactly(2))->method('setId')
            ->willReturnCallback(function (string $id) use ($currency, &$savedIds) {
                $savedIds[] = $id;
                return $currency;
            });
        $currency->expects($this->exactly(2))->method('save')->willReturnSelf();

        $importer = new FakeImporter(
            $this->getCurrencyFactory($currency),
            $this->getState(State::MODE_DEVELOPER),
            $this->getDeploymentConfig(null)
        );

        $importer->importRates();
        $this->assertSame(['EUR', 'USD'], $savedIds);
    }

    public function testImportRatesSavesNothingWhenBlocked(): void
    {
        $currency = $this->getCurrency(['EUR', 'USD'], ['EUR', 'USD']);
        $currency->expects($this->never())->method('setId');
        $currency->expects($this->never())->method('save');

        $importer = new FakeImporter(
            $this->getCurrencyFactory($currency),
            $this->getState(State::MODE_PRODUCTION),
            $this->getDeploymentConfig(null)
        );

        $importer->importRates();
        $this->assertCount(1, $importer->getMessages());
    }

    /**
     * @param string[] $allowedCurrencies
     * @param string[] $baseCurrencies
     */
    private function getImporter(
        string $mode,
        mixed $allowProduction,
        array $allowedCurrencies = ['EUR', 'USD'],
        array $baseCurrencies = ['EUR', 'USD']
    ): FakeImporter {
        return new FakeImporter(
            $this->getCurrencyFactory($this->getCurrency($allowedCurrencies, $baseCurrencies)),
            $this->getState($mode),
            $this->getDeploymentConfig($allowProduction)
        );
    }

    /**
     * @param string[] $allowedCurrencies
     * @param string[] $baseCurrencies
     */
    private function getCurrency(array $allowedCurrencies, array $baseCurrencies): Currency&MockObject
    {
        $currency = $this->getMockBuilder(Currency::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getConfigAllowCurrencies', 'getConfigBaseCurrencies', 'setId', 'save'])
            ->getMock();
        $currency->method('getConfigAllowCurrencies')->willReturn($allowedCurrencies);
        $currency->method('getConfigBaseCurrencies')->willReturn($baseCurrencies);

        return $currency;
    }

    private function getCurrencyFactory(Currency $currency): CurrencyFactory
    {
        $currencyFactory = $this->createMock(CurrencyFactory::class);
        $currencyFactory->method('create')->willReturn($currency);

        return $currencyFactory;
    }

    private function getState(string $mode): State
    {
        $state = $this->createMock(State::class);
        $state->method('getMode')->willReturn($mode);

        return $state;
    }

    private function getDeploymentConfig(mixed $allowProduction): DeploymentConfig
    {
        $deploymentConfig = $this->createMock(DeploymentConfig::class);
        $deploymentConfig->method('get')
            ->with(FakeImporter::CONFIG_PATH_ALLOW_PRODUCTION)
            ->willReturn($allowProduction);

        return $deploymentConfig;
    }
}
