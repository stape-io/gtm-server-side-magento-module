<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use Magento\Framework\Session\Config\ConfigInterface as SessionConfig;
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
    public function testSessionStart(
        bool $expected,
        string $method,
        string $uri,
        array $cookies,
        string $configuredName,
        bool $allowedByCore
    ): void {
        $sessionConfig = $this->createMock(SessionConfig::class);
        $sessionConfig->method('getName')->willReturn($configuredName);

        $plugin = new SessionStartCheckerPlugin(
            $this->createRequest($method, $uri, $cookies),
            $sessionConfig,
            new IdEndpoint()
        );

        $this->assertSame($expected, $plugin->afterCheck(new SessionStartChecker(), $allowedByCore));
    }

    public static function requestProvider(): array
    {
        $session = [session_name() => 'abc'];

        return [
            'endpoint, no session cookie' => [false, 'POST', self::ENDPOINT, [], '', true],
            'endpoint, empty session cookie' => [false, 'POST', self::ENDPOINT, [session_name() => ''], '', true],
            'endpoint, visitor with a session' => [true, 'POST', self::ENDPOINT, $session, '', true],
            'endpoint, configured session name' => [true, 'POST', self::ENDPOINT, ['SHOP' => 'abc'], 'SHOP', true],
            'endpoint, cookie of another session' => [false, 'POST', self::ENDPOINT, $session, 'SHOP', true],
            'GET on the endpoint' => [true, 'GET', self::ENDPOINT, [], '', true],
            'path under the endpoint' => [true, 'POST', self::ENDPOINT . '/more', [], '', true],
            'another page' => [true, 'POST', '/checkout/cart/add', [], '', true],
            'refused by core' => [false, 'POST', self::ENDPOINT, $session, '', false],
        ];
    }
}
