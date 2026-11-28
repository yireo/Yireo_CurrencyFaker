<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration\Traits;

use Magento\Directory\Model\Currency\Import\Factory;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\State;
use Yireo\CurrencyFaker\Currency\Import\FakeImporter;

trait CurrencyRates
{
    use ObjectManagerAware;

    private function setRate(string $currencyFrom, string $currencyTo, float $rate): void
    {
        $resource = $this->getObject(ResourceConnection::class);
        $resource->getConnection()->insertOnDuplicate(
            $resource->getTableName('directory_currency_rate'),
            ['currency_from' => $currencyFrom, 'currency_to' => $currencyTo, 'rate' => $rate],
            ['rate']
        );
    }

    private function getRate(string $currencyFrom, string $currencyTo): float
    {
        $resource = $this->getObject(ResourceConnection::class);
        $connection = $resource->getConnection();
        $select = $connection->select()
            ->from($resource->getTableName('directory_currency_rate'), 'rate')
            ->where('currency_from = ?', $currencyFrom)
            ->where('currency_to = ?', $currencyTo);

        return (float)$connection->fetchOne($select);
    }

    private function createImporter(string $mode, mixed $allowProduction = null): FakeImporter
    {
        $deploymentConfig = $this->createMock(DeploymentConfig::class);
        $deploymentConfig->method('get')->willReturnMap([
            [FakeImporter::CONFIG_PATH_ALLOW_PRODUCTION, null, $allowProduction],
        ]);

        return $this->createObject(FakeImporter::class, [
            'appState' => $this->createObject(State::class, ['mode' => $mode]),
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
