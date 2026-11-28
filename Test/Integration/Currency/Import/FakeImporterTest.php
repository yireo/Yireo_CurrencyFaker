<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration\Currency\Import;

use Magento\Directory\Model\Currency\Import\Factory;
use Magento\Directory\Model\CurrencyFactory;
use Magento\Framework\App\State;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\CurrencyFaker\Test\Integration\Traits\CurrencyRates;

#[AppArea('adminhtml')]
#[DbIsolation(true)]
class FakeImporterTest extends TestCase
{
    use CurrencyRates;

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    public function testFetchedRatesInDeveloperModeCanBeSaved(): void
    {
        $this->setRate('USD', 'EUR', 99);

        $importer = Bootstrap::getObjectManager()->get(Factory::class)->create('fake');
        $rates = $importer->fetchRates();

        $this->assertSame([], $importer->getMessages());
        $this->assertSame(['EUR', 'USD'], array_keys($rates['USD']));

        Bootstrap::getObjectManager()->get(CurrencyFactory::class)->create()->saveRates($rates);
        $rate = $this->getRate('USD', 'EUR');
        $this->assertGreaterThanOrEqual(0.5, $rate);
        $this->assertLessThanOrEqual(1.5, $rate);
    }

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    public function testFetchRatesInProductionModeIsBlocked(): void
    {
        $importer = $this->createImporter(State::MODE_PRODUCTION);

        $this->assertSame([], $importer->fetchRates());
        $this->assertCount(1, $importer->getMessages());
    }

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    public function testFetchRatesInProductionModeWithStringFalseFlagIsBlocked(): void
    {
        $importer = $this->createImporter(State::MODE_PRODUCTION, 'false');

        $this->assertSame([], $importer->fetchRates());
        $this->assertCount(1, $importer->getMessages());
    }

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    public function testFetchRatesInProductionModeWithFlagIsAllowed(): void
    {
        $importer = $this->createImporter(State::MODE_PRODUCTION, true);
        $rates = $importer->fetchRates();

        $this->assertSame([], $importer->getMessages());
        $this->assertGreaterThanOrEqual(0.5, $rates['USD']['EUR']);
        $this->assertLessThanOrEqual(1.5, $rates['USD']['EUR']);
    }
}
