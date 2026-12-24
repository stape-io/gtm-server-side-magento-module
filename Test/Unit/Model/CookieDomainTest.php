<?php

namespace Stape\Gtm\Test\Unit\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\CookieDomain;

class CookieDomainTest extends TestCase
{
    private const HOST = 'www.shop.example.co.uk';
    private const DOMAIN_LIST = __DIR__ . '/../Fixture/public-suffix-list.dat';
    private const CACHE_KEY = 'STAPE_COOKIE_DOMAIN__STORE__2';

    public function testFindsTheRegistrableDomainAndCachesIt(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturn(false);
        $cache->expects($this->once())->method('save')->with('example.co.uk', self::CACHE_KEY);

        $this->assertSame('example.co.uk', $this->createCookieDomain($cache, self::DOMAIN_LIST)->getDomain());
    }

    /**
     * @dataProvider missingListProvider
     */
    public function testFallsBackToTheHostWithoutCachingIt(?string $domainListUrl): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturn(false);
        $cache->expects($this->never())->method('save');

        $this->assertSame(self::HOST, $this->createCookieDomain($cache, $domainListUrl)->getDomain());
    }

    public static function missingListProvider(): array
    {
        return [
            'no list configured' => [null],
            'list cannot be read' => [__DIR__ . '/no-such-list.dat'],
        ];
    }

    public function testTakesTheDomainFromTheCache(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->with(self::CACHE_KEY)->willReturn('cached.example');
        $cache->expects($this->never())->method('save');

        $this->assertSame('cached.example', $this->createCookieDomain($cache, self::DOMAIN_LIST)->getDomain());
    }

    private function createCookieDomain(CacheInterface $cache, ?string $domainListUrl): CookieDomain
    {
        $configProvider = $this->createMock(ConfigProvider::class);
        $configProvider->method('getDomainListUrl')->willReturn($domainListUrl);
        $request = $this->createMock(HttpRequest::class);
        $request->method('getHttpHost')->willReturn(self::HOST);
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(2);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return new CookieDomain($configProvider, $request, $cache, $storeManager);
    }
}
