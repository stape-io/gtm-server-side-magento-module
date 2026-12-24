<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use Magento\Framework\Session\SessionStartChecker;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Model\SbpEndpoint;
use Stape\Gtm\Plugin\SessionStartCheckerPlugin;
use Stape\Gtm\Test\Unit\CreatesRequest;

class SessionStartCheckerPluginTest extends TestCase
{
    use CreatesRequest;

    /**
     * @dataProvider requestProvider
     */
    public function testSessionStart(bool $expected, string $uri, bool $allowedByCore): void
    {
        $plugin = new SessionStartCheckerPlugin(
            $this->createRequest('POST', $uri),
            new SbpEndpoint()
        );

        $this->assertSame($expected, $plugin->afterCheck(new SessionStartChecker(), $allowedByCore));
    }

    public static function requestProvider(): array
    {
        return [
            'endpoint' => [false, '/stape_keeper/id/create', true],
            'another page' => [true, '/checkout/cart/add', true],
            'another page, refused by core' => [false, '/checkout/cart/add', false],
        ];
    }
}
