<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Plugin\HttpPlugin;
use Stape\Gtm\Test\Unit\Fake\CookieManager;
use Stape\Gtm\Test\Unit\SbpCookieTestCase;

class HttpPluginTest extends SbpCookieTestCase
{
    private const NEW_VALUE = 'new-value';

    /**
     * @dataProvider responseProvider
     */
    public function testResponse(array $settings, array $received, array $expectedValues): void
    {
        $configProvider = $this->createConfigProvider(...$settings);
        $cookieManager = new CookieManager($received);

        $this->createPlugin($configProvider, $cookieManager)
            ->beforeSendResponse($this->createMock(HttpResponse::class));

        $this->assertSent($expectedValues, $cookieManager);
    }

    public static function responseProvider(): array
    {
        $existing = ['_sbp' => self::EXISTING_VALUE];

        return [
            'module off, cookie sent' => [[false, true, false], $existing, ['deleted']],
            'module off, no cookie' => [[false, true, false], [], []],
            'cookie keeper off, cookie sent' => [[true, false, false], $existing, ['deleted']],
            'cookie keeper off, no cookie' => [[true, false, false], [], []],
            'waiting, cookie sent' => [[true, true, true], $existing, []],
            'waiting, no cookie' => [[true, true, true], [], []],
            'setting off, cookie sent' => [[true, true, false], $existing, [self::EXISTING_VALUE]],
            'setting off, no cookie' => [[true, true, false], [], [self::NEW_VALUE]],
        ];
    }

    private function createPlugin(ConfigProvider $configProvider, CookieManager $cookieManager): HttpPlugin
    {
        $encryptor = $this->createMock(EncryptorInterface::class);
        $encryptor->method('hash')->willReturn(self::NEW_VALUE);

        return new HttpPlugin(
            $this->createSbpCookie($configProvider, $cookieManager),
            $this->createMock(RemoteAddress::class),
            $configProvider,
            $encryptor
        );
    }
}
