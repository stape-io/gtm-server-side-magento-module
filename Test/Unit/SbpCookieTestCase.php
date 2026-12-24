<?php

namespace Stape\Gtm\Test\Unit;

use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\CookieDomain;
use Stape\Gtm\Model\SbpCookie;
use Stape\Gtm\Test\Unit\Fake\CookieManager;

abstract class SbpCookieTestCase extends TestCase
{
    protected const EXISTING_VALUE = 'existing-value';

    private const ATTRIBUTES = [
        'http_only' => false,
        'secure' => true,
        'duration' => 63072000,
        'path' => '/',
        'domain' => '.example.co.uk',
    ];

    protected function createConfigProvider(bool $active, bool $cookieKeeper, bool $waits): ConfigProvider
    {
        $configProvider = $this->createMock(ConfigProvider::class);
        $configProvider->method('isActive')->willReturn($active);
        $configProvider->method('useCookieKeeper')->willReturn($cookieKeeper);
        $configProvider->method('waitsForMarketingConsent')->willReturn($waits);

        return $configProvider;
    }

    protected function createSbpCookie(CookieManager $cookieManager): SbpCookie
    {
        $metadataFactory = $this->createMock(CookieMetadataFactory::class);
        $metadataFactory->method('createPublicCookieMetadata')->willReturn(new PublicCookieMetadata());

        $cookieDomain = $this->createMock(CookieDomain::class);
        $cookieDomain->method('getDomain')->willReturn('example.co.uk');

        return new SbpCookie($cookieManager, $metadataFactory, $cookieDomain);
    }

    protected function assertSent(array $expectedValues, CookieManager $cookieManager): void
    {
        $expected = [];
        foreach ($expectedValues as $value) {
            $expected[] = ['_sbp' => $value] + self::ATTRIBUTES;
        }

        $sent = [];
        foreach ($cookieManager->sent as $cookie) {
            $sent[] = array_intersect_key($cookie, ['_sbp' => null] + self::ATTRIBUTES);
        }

        $this->assertEquals($expected, $sent);
    }
}
