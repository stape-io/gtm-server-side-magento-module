<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use GuzzleHttp\ClientFactory;
use Magento\Csp\Model\Collector\DynamicCollector;
use Magento\Csp\Model\Policy\FetchPolicyFactory;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Request\PathInfo;
use Magento\Framework\App\Request\PathInfoProcessorInterface;
use Magento\Framework\App\Route\ConfigInterface as RouteConfig;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Escaper;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfig;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;
use Magento\Framework\Stdlib\StringUtils;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Log\LoggerInterface;
use Stape\Gtm\Controller\SameOrigin\Proxy;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\SameOrigin\BasePath;
use Stape\Gtm\Model\SameOrigin\ClientIp;
use Stape\Gtm\Model\SameOrigin\ProxyContext;
use Stape\Gtm\Model\SameOrigin\ServiceWorkerPatch;
use Stape\Gtm\Model\SnippetProvider;
use Stape\Gtm\Plugin\CspObserverPlugin;

class CspObserverPluginTest extends TestCase
{
    /**
     * @var ProxyContext
     */
    private $proxyContext;

    /**
     * @var CspObserverPlugin
     */
    private $plugin;

    protected function setUp(): void
    {
        $this->proxyContext = new ProxyContext();
        $this->plugin = new CspObserverPlugin(
            $this->createMock(ConfigProvider::class),
            $this->mockGenerated(FetchPolicyFactory::class),
            $this->createMock(DynamicCollector::class),
            $this->createMock(StoreManagerInterface::class),
            $this->createMock(SnippetProvider::class),
            $this->proxyContext
        );
    }

    public function testPageKeepsCspHeader(): void
    {
        $this->assertTrue($this->rendersCspHeader($this->createRequest()));
    }

    public function testProxiedResponseHasNoCspHeader(): void
    {
        $request = $this->createRequest();
        $this->failProxying($request);

        $this->assertFalse($this->rendersCspHeader($request));
    }

    public function testPageAfterFailedProxiedRequestKeepsCspHeader(): void
    {
        $this->failProxying($this->createRequest());

        $this->assertTrue($this->rendersCspHeader($this->createRequest()));
    }

    public function testPageOnReusedRequestObjectKeepsCspHeader(): void
    {
        $request = $this->createRequest();
        if (!method_exists($request, '_resetState')) {
            $this->markTestSkipped('Magento reuses the request object since 2.4.7');
        }
        $this->failProxying($request);
        $request->_resetState();

        $this->assertTrue($this->rendersCspHeader($request));
    }

    public function testVisitorCannotRemoveCspHeader(): void
    {
        $proxied = $this->createRequest();
        $this->failProxying($proxied);
        $marks = $proxied->getMetadata();
        $this->assertNotEmpty($marks);

        $request = $this->createRequest($marks);
        $request->setParams($marks);
        $request->setQueryValue($marks);
        $request->setPostValue($marks);
        $request->getHeaders()->addHeaders($marks);

        $this->assertTrue($this->rendersCspHeader($request));
    }

    private function rendersCspHeader(HttpRequest $request): bool
    {
        $rendered = false;
        $this->plugin->aroundExecute(
            $this->createMock(ObserverInterface::class),
            function () use (&$rendered) {
                $rendered = true;
            },
            new Observer(['event' => new Event(['request' => $request])])
        );

        return $rendered;
    }

    private function failProxying(HttpRequest $request): void
    {
        $failure = new \RuntimeException('No configuration');
        $configProvider = $this->createMock(ConfigProvider::class);
        $configProvider->method('getSameOriginApiKey')->willThrowException($failure);

        $proxy = new Proxy(
            $request,
            $this->mockGenerated(RawFactory::class),
            $configProvider,
            $this->createMock(StoreManagerInterface::class),
            $this->mockGenerated(ClientFactory::class),
            $this->createMock(Escaper::class),
            $this->createMock(SessionConfig::class),
            $this->createMock(UriFactoryInterface::class),
            $this->createMock(LoggerInterface::class),
            $this->createMock(ServiceWorkerPatch::class),
            $this->createMock(BasePath::class),
            $this->proxyContext,
            $this->createMock(ClientIp::class)
        );

        try {
            $proxy->execute();
            $this->fail('The proxied request was expected to fail');
        } catch (\RuntimeException $e) {
            $this->assertSame($failure, $e);
        }
    }

    private function createRequest(array $cookies = []): HttpRequest
    {
        $cookieReader = $this->createMock(CookieReaderInterface::class);
        $cookieReader->method('getCookie')->willReturnCallback(
            function ($name, $default = null) use ($cookies) {
                return $cookies[$name] ?? $default;
            }
        );

        return new HttpRequest(
            $cookieReader,
            new StringUtils(),
            $this->createMock(RouteConfig::class),
            $this->createMock(PathInfoProcessorInterface::class),
            $this->createMock(ObjectManagerInterface::class),
            null,
            [],
            new PathInfo()
        );
    }

    /**
     * Mock a factory that Magento generates and that may not exist yet
     *
     * @param string $className
     * @return \PHPUnit\Framework\MockObject\MockObject
     */
    private function mockGenerated(string $className)
    {
        return $this->getMockBuilder($className)->disableOriginalConstructor()->getMock();
    }
}
