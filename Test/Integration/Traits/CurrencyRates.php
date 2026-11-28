<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration\Traits;

use Magento\Directory\Model\Currency\Import\Factory;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\State;
use Magento\TestFramework\Helper\Bootstrap;
use Yireo\CurrencyFaker\Currency\Import\FakeImporter;

trait CurrencyRates
{
    private function setRate(string $currencyFrom, string $currencyTo, float $rate): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $resource->getConnection()->insertOnDuplicate(
            $resource->getTableName('directory_currency_rate'),
            ['currency_from' => $currencyFrom, 'currency_to' => $currencyTo, 'rate' => $rate],
            ['rate']
        );
    }

    private function getRate(string $currencyFrom, string $currencyTo): float
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('directory_currency_rate'), 'rate')
            ->where('currency_from = ?', $currencyFrom)
            ->where('currency_to = ?', $currencyTo);

        return (float)$connection->fetchOne($select);
    }

    private function createImporter(string $mode, mixed $allowProduction = null): FakeImporter
    {
        $objectManager = Bootstrap::getObjectManager();
        $deploymentConfig = $this->createMock(DeploymentConfig::class);
        $deploymentConfig->method('get')->willReturnMap([
            [FakeImporter::CONFIG_PATH_ALLOW_PRODUCTION, null, $allowProduction],
        ]);

        return $objectManager->create(FakeImporter::class, [
            'appState' => $objectManager->create(State::class, ['mode' => $mode]),
            'deploymentConfig' => $deploymentConfig,
        ]);
    }

    private function createImportFactory(FakeImporter $importer): Factory
    {
        $factory = $this->createMock(Factory::class);
        $factory->method('create')->with('fake')->willReturn($importer);

        return $factory;
    }
}
