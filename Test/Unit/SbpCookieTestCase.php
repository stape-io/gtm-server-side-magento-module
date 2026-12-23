<?php

namespace Stape\Gtm\Test\Unit;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Model\ConfigProvider;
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

    protected function createSbpCookie(ConfigProvider $configProvider, CookieManager $cookieManager): SbpCookie
    {
        $metadataFactory = $this->createMock(CookieMetadataFactory::class);
        $metadataFactory->method('createPublicCookieMetadata')->willReturn(new PublicCookieMetadata());

        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->with('STAPE_COOKIE_DOMAIN__STORE__1')->willReturn('example.co.uk');

        return new SbpCookie(
            $cookieManager,
            $metadataFactory,
            $configProvider,
            $this->createMock(HttpRequest::class),
            $cache,
            $storeManager
        );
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
