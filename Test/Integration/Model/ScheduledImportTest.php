<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration\Model;

use Magento\Directory\Model\Observer;
use Magento\Framework\App\State;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\CurrencyFaker\Test\Integration\Traits\CurrencyRates;

#[AppArea('crontab')]
#[DbIsolation(true)]
class ScheduledImportTest extends TestCase
{
    use CurrencyRates;

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    #[Config(Observer::IMPORT_ENABLE, '1', 'store', 'default')]
    #[Config(Observer::IMPORT_SERVICE, 'fake', 'store', 'default')]
    #[Config(Observer::CRON_STRING_PATH, '0 1 * * *', 'store', 'default')]
    #[Config(Observer::XML_PATH_ERROR_RECIPIENT, '', 'store', 'default')]
    public function testScheduledImportSavesFakeRatesInDeveloperMode(): void
    {
        $this->setRate('USD', 'EUR', 99);

        Bootstrap::getObjectManager()->create(Observer::class)->scheduledUpdateCurrencyRates(null);

        $rate = $this->getRate('USD', 'EUR');
        $this->assertGreaterThanOrEqual(0.5, $rate);
        $this->assertLessThanOrEqual(1.5, $rate);
    }

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    #[Config(Observer::IMPORT_ENABLE, '1', 'store', 'default')]
    #[Config(Observer::IMPORT_SERVICE, 'fake', 'store', 'default')]
    #[Config(Observer::CRON_STRING_PATH, '0 1 * * *', 'store', 'default')]
    #[Config(Observer::XML_PATH_ERROR_RECIPIENT, '', 'store', 'default')]
    public function testScheduledImportKeepsExistingRatesWhenBlocked(): void
    {
        $this->setRate('USD', 'EUR', 99);

        $importFactory = $this->createImportFactory($this->createImporter(State::MODE_PRODUCTION));
        Bootstrap::getObjectManager()->create(Observer::class, ['importFactory' => $importFactory])
            ->scheduledUpdateCurrencyRates(null);

        $this->assertSame(99.0, $this->getRate('USD', 'EUR'));
    }
}
