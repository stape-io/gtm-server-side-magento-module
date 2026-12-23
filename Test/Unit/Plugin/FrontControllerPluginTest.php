<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResponseInterface;
use Stape\Gtm\Model\Http\NotCacheableResponse;
use Stape\Gtm\Model\SbpEndpoint;
use Stape\Gtm\Plugin\FrontControllerPlugin;
use Stape\Gtm\Test\Unit\CreatesRequest;
use Stape\Gtm\Test\Unit\Fake\CookieManager;
use Stape\Gtm\Test\Unit\SbpCookieTestCase;

class FrontControllerPluginTest extends SbpCookieTestCase
{
    use CreatesRequest;

    private const ENDPOINT = '/stape_keeper/id/create';

    /**
     * @dataProvider endpointProvider
     */
    public function testAnswersEndpointWithoutRouting(string $uri, string $baseUrl, ?string $storeCode): void
    {
        $cookieManager = new CookieManager([]);

        $this->assertAnswers($this->createRequest('POST', $uri, [], $baseUrl, $storeCode), true, $cookieManager);

        $this->assertCount(1, $cookieManager->sent);
    }

    public static function endpointProvider(): array
    {
        return [
            'exact path' => [self::ENDPOINT, '', null],
            'trailing slash' => [self::ENDPOINT . '/', '', null],
            'query string' => [self::ENDPOINT . '?a=b', '', null],
            'store code' => ['/second_store' . self::ENDPOINT, '', 'second_store'],
            'subfolder' => ['/shop' . self::ENDPOINT, '/shop', null],
            'subfolder and store code' => ['/shop/second_store' . self::ENDPOINT, '/shop', 'second_store'],
        ];
    }

    /**
     * @dataProvider otherRequestProvider
     */
    public function testLeavesOtherRequestsToMagento(string $method, string $uri): void
    {
        $cookieManager = new CookieManager([]);
        $request = $this->createRequest($method, $uri);
        $routed = $this->createMock(ResponseInterface::class);
        $response = $this->createMock(NotCacheableResponse::class);
        $response->expects($this->never())->method($this->anything());

        $result = $this->createPlugin(true, $cookieManager, $response)->aroundDispatch(
            $this->createMock(FrontControllerInterface::class),
            function (...$arguments) use ($request, $routed) {
                $this->assertSame([$request], $arguments);

                return $routed;
            },
            $request
        );

        $this->assertSame($routed, $result);
        $this->assertSent([], $cookieManager);
    }

    public static function otherRequestProvider(): array
    {
        return [
            'GET on the endpoint' => ['GET', self::ENDPOINT],
            'HEAD on the endpoint' => ['HEAD', self::ENDPOINT],
            'OPTIONS on the endpoint' => ['OPTIONS', self::ENDPOINT],
            'PUT on the endpoint' => ['PUT', self::ENDPOINT],
            'path under it' => ['POST', self::ENDPOINT . '/more'],
            'path above it' => ['POST', '/stape_keeper/id'],
            'similar end' => ['POST', self::ENDPOINT . 'd'],
            'similar beginning' => ['POST', '/my_stape_keeper/id/create'],
            'unknown store code' => ['POST', '/no_such_store' . self::ENDPOINT],
            'home page' => ['GET', '/'],
            'add to cart' => ['POST', '/checkout/cart/add'],
        ];
    }

    public function testSetsNewRandomValueForEachVisitorWhileWaiting(): void
    {
        $firstVisitor = new CookieManager([]);
        $secondVisitor = new CookieManager([]);

        $this->assertAnswers($this->createRequest('POST', self::ENDPOINT), true, $firstVisitor);
        $this->assertAnswers($this->createRequest('POST', self::ENDPOINT), true, $secondVisitor);

        $firstValue = $firstVisitor->sent[0]['_sbp'];
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $firstValue);
        $this->assertSent([$firstValue], $firstVisitor);
        $this->assertNotSame($firstValue, $secondVisitor->sent[0]['_sbp']);
    }

    public function testKeepsExistingValue(): void
    {
        $cookieManager = new CookieManager(['_sbp' => self::EXISTING_VALUE]);

        $this->assertAnswers($this->createRequest('POST', self::ENDPOINT), true, $cookieManager);

        $this->assertSent([], $cookieManager);
    }

    public function testSetsNothingWhenNotWaiting(): void
    {
        $cookieManager = new CookieManager([]);

        $this->assertAnswers($this->createRequest('POST', self::ENDPOINT), false, $cookieManager);

        $this->assertSent([], $cookieManager);
    }

    private function assertAnswers(HttpRequest $request, bool $waits, CookieManager $cookieManager): void
    {
        $response = $this->createMock(NotCacheableResponse::class);
        $response->expects($this->once())->method('setNoCacheHeaders');
        $response->expects($this->once())->method('setHttpResponseCode')->with(204);

        $result = $this->createPlugin($waits, $cookieManager, $response)->aroundDispatch(
            $this->createMock(FrontControllerInterface::class),
            function () {
                $this->fail('The request went on to the routers');
            },
            $request
        );

        $this->assertSame($response, $result);
    }

    private function createPlugin(
        bool $waits,
        CookieManager $cookieManager,
        NotCacheableResponse $response
    ): FrontControllerPlugin {
        $configProvider = $this->createConfigProvider(true, true, $waits);

        return new FrontControllerPlugin(
            new SbpEndpoint(),
            $configProvider,
            $this->createSbpCookie($configProvider, $cookieManager),
            $response
        );
    }
}
