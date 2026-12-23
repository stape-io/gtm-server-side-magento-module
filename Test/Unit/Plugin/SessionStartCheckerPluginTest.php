<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use Magento\Framework\Session\SessionStartChecker;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Model\IdEndpoint;
use Stape\Gtm\Plugin\SessionStartCheckerPlugin;
use Stape\Gtm\Test\Unit\CreatesRequest;

class SessionStartCheckerPluginTest extends TestCase
{
    use CreatesRequest;

    private const ENDPOINT = '/stape_keeper/id/create';

    /**
     * @dataProvider requestProvider
     */
    public function testSessionStart(bool $expected, string $method, string $uri, bool $allowedByCore): void
    {
        $plugin = new SessionStartCheckerPlugin(
            $this->createRequest($method, $uri, [session_name() => 'abc']),
            new IdEndpoint()
        );

        $this->assertSame($expected, $plugin->afterCheck(new SessionStartChecker(), $allowedByCore));
    }

    public static function requestProvider(): array
    {
        return [
            'endpoint' => [false, 'POST', self::ENDPOINT, true],
            'GET on the endpoint' => [true, 'GET', self::ENDPOINT, true],
            'path under the endpoint' => [true, 'POST', self::ENDPOINT . '/more', true],
            'another page' => [true, 'POST', '/checkout/cart/add', true],
            'another page, refused by core' => [false, 'POST', '/checkout/cart/add', false],
        ];
    }
}
