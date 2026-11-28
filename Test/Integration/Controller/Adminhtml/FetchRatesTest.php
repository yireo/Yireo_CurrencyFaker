<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration\Controller\Adminhtml;

use Magento\Backend\Model\Session;
use Magento\Directory\Model\Currency\Import\Factory;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\State;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\ObjectManager;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Constraint\Callback;
use Yireo\CurrencyFaker\Test\Integration\Traits\CurrencyRates;

#[DbIsolation(true)]
class FetchRatesTest extends AbstractBackendController
{
    use CurrencyRates;

    protected function setUp(): void
    {
        $this->resource = 'Magento_CurrencySymbol::currency_rates';
        $this->uri = 'backend/admin/system_currency/fetchRates';
        $this->httpMethod = HttpRequest::METHOD_POST;

        parent::setUp();
    }

    protected function tearDown(): void
    {
        $objectManager = $this->_objectManager;
        if ($objectManager instanceof ObjectManager) {
            $objectManager->removeSharedInstance(Factory::class);
        }

        parent::tearDown();
    }

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    public function testFetchRatesWithFakeService(): void
    {
        $this->dispatchFetchRates();

        $this->assertRedirect();
        $this->assertSessionMessages(
            $this->containsMessage('to apply the rates we found.'),
            MessageInterface::TYPE_SUCCESS
        );

        $rates = $this->_objectManager->get(Session::class)->getRates();
        $this->assertIsArray($rates);
        $this->assertGreaterThanOrEqual(0.5, $rates['USD']['EUR']);
        $this->assertLessThanOrEqual(1.5, $rates['USD']['EUR']);
    }

    #[Config('currency/options/allow', 'USD,EUR', 'store', 'default')]
    #[Config('currency/options/base', 'USD', 'store', 'default')]
    public function testFetchRatesWithFakeServiceShowsWarningWhenBlocked(): void
    {
        $objectManager = $this->_objectManager;
        $this->assertInstanceOf(ObjectManager::class, $objectManager);
        $objectManager->addSharedInstance(
            $this->createImportFactory($this->createImporter(State::MODE_PRODUCTION)),
            Factory::class
        );

        $this->dispatchFetchRates();

        $this->assertSessionMessages(
            $this->containsMessage('Yireo_CurrencyFaker only generates fake currency rates in developer mode.'),
            MessageInterface::TYPE_WARNING
        );
        $this->assertSame([], $this->_objectManager->get(Session::class)->getRates());
    }

    private function containsMessage(string $text): Callback
    {
        return $this->callback(function (array $messages) use ($text): bool {
            foreach ($messages as $message) {
                if (str_contains((string)$message, $text)) {
                    return true;
                }
            }

            return false;
        });
    }

    private function dispatchFetchRates(): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue(['rate_services' => 'fake']);
        $this->dispatch('backend/admin/system_currency/fetchRates');
    }
}
