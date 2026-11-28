<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration\Currency\Import;

use Magento\Directory\Model\Currency\Import\Config;
use Magento\Directory\Model\Currency\Import\Factory;
use Magento\Directory\Model\Currency\Import\Source\Service;
use PHPUnit\Framework\TestCase;
use Yireo\CurrencyFaker\Test\Integration\Traits\ObjectManagerAware;
use Yireo\CurrencyFaker\Currency\Import\FakeImporter;

class ServiceRegistrationTest extends TestCase
{
    use ObjectManagerAware;

    public function testServiceIsRegisteredInImportConfig(): void
    {
        $config = $this->getObject(Config::class);

        $this->assertContains('fake', $config->getAvailableServices());
        $this->assertSame(FakeImporter::class, $config->getServiceClass('fake'));
        $this->assertSame('Yireo Faker', (string)$config->getServiceLabel('fake'));
    }

    public function testServiceIsAvailableAsOption(): void
    {
        $options = $this->createObject(Service::class)->toOptionArray();
        $labels = [];
        foreach ($options as $option) {
            $labels[$option['value']] = (string)$option['label'];
        }

        $this->assertArrayHasKey('fake', $labels);
        $this->assertSame('Yireo Faker', $labels['fake']);
    }

    public function testFactoryCreatesFakeImporter(): void
    {
        $factory = $this->getObject(Factory::class);

        $this->assertInstanceOf(FakeImporter::class, $factory->create('fake'));
    }
}
