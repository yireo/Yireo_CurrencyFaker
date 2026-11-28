<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration\Traits;

use Magento\TestFramework\Helper\Bootstrap;

trait ObjectManagerAware
{
    /**
     * @template T of object
     * @param class-string<T> $className
     * @return T
     */
    private function getObject(string $className): object
    {
        $object = Bootstrap::getObjectManager()->get($className);
        $this->assertInstanceOf($className, $object);

        return $object;
    }

    /**
     * @template T of object
     * @param class-string<T> $className
     * @param array<string, mixed> $arguments
     * @return T
     */
    private function createObject(string $className, array $arguments = []): object
    {
        $object = Bootstrap::getObjectManager()->create($className, $arguments);
        $this->assertInstanceOf($className, $object);

        return $object;
    }
}
