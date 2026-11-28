<?php declare(strict_types=1);

namespace Yireo\CurrencyFaker\Test\Integration;

use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegisteredForReal;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;
    use AssertModuleIsRegisteredForReal;

    public function testIfModuleWorks(): void
    {
        $this->assertModuleIsEnabled('Yireo_CurrencyFaker');
        $this->assertModuleIsRegistered('Yireo_CurrencyFaker');
        $this->assertModuleIsRegisteredForReal('Yireo_CurrencyFaker');
    }
}
