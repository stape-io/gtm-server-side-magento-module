<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use GuzzleHttp\ClientFactory;
use Magento\Csp\Model\Collector\DynamicCollector;
use Magento\Csp\Model\Collector\FetchPolicyMerger;
use Magento\Csp\Model\Policy\FetchPolicy;
use Magento\Csp\Model\Policy\FetchPolicyFactory;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Escaper;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfig;
use Magento\Framework\View\Helper\SecureHtmlRender\HtmlRenderer;
use Magento\Framework\View\Helper\SecureHtmlRender\TagData;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Log\LoggerInterface;
use Stape\Gtm\Controller\SameOrigin\Proxy;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\ConsentReader;
use Stape\Gtm\Model\SameOrigin\BasePath;
use Stape\Gtm\Model\SameOrigin\ClientIp;
use Stape\Gtm\Model\SameOrigin\ProxyContext;
use Stape\Gtm\Model\SameOrigin\ServiceWorkerPatch;
use Stape\Gtm\Model\SnippetProvider;
use Stape\Gtm\Plugin\CspObserverPlugin;
use Stape\Gtm\Test\Unit\CreatesConsentReader;
use Stape\Gtm\Test\Unit\CreatesRequest;

class CspObserverPluginTest extends TestCase
{
    use CreatesConsentReader;
    use CreatesRequest;

    private const SNIPPET = "<script>\nloader();\n</script><script src=\"https://example.com/a.js\"></script>";
    private const SNIPPET_HASH = '6ijz+jYcwbdPRGsZ8G99BBXh272ZdxXuvy3/PugeDfY=';

    /**
     * @var ProxyContext
     */
    private $proxyContext;

    /**
     * @var DynamicCollector
     */
    private $collector;

    protected function setUp(): void
    {
        $this->proxyContext = new ProxyContext();
        $this->collector = new DynamicCollector(new FetchPolicyMerger());
    }

    public function testAllowsTheConsentReaderByTheHashOfThePrintedText(): void
    {
        $consentReader = $this->createConsentReader(true);
        $html = (new HtmlRenderer(new Escaper()))
            ->renderTag(new TagData('script', [], $consentReader->getScript(), false));
        $this->assertSame(1, preg_match('/^<script>(.*)<\/script>$/s', $html, $printed));

        $this->assertSame(
            [self::SNIPPET_HASH, base64_encode(hash('sha256', $printed[1], true))],
            $this->collectScriptHashes(true, $consentReader)
        );
    }

    public function testAllowsOnlyTheSnippetWhenNotWaiting(): void
    {
        $this->assertSame([self::SNIPPET_HASH], $this->collectScriptHashes(true, $this->createConsentReader(false)));
    }

    public function testAddsNothingWhenTheModuleIsOff(): void
    {
        $this->assertSame([], $this->collectScriptHashes(false, $this->createConsentReader(false)));
    }

    public function testPageKeepsCspHeader(): void
    {
        $this->assertTrue($this->rendersCspHeader($this->createRequest('GET', '/')));
    }

    public function testProxiedRequestGetsNoCspHeader(): void
    {
        $request = $this->createRequest('GET', '/');
        $this->failProxying($request);

        $this->assertFalse($this->rendersCspHeader($request));
    }

    public function testPageAfterFailedProxiedRequestKeepsCspHeader(): void
    {
        $this->failProxying($this->createRequest('GET', '/'));

        $this->assertTrue($this->rendersCspHeader($this->createRequest('GET', '/')));
    }

    public function testPageOnReusedRequestObjectKeepsCspHeader(): void
    {
        $request = $this->createRequest('GET', '/');
        if (!method_exists($request, '_resetState')) {
            $this->markTestSkipped('Magento reuses the request object since 2.4.7');
        }
        $this->failProxying($request);
        $request->_resetState();

        $this->assertTrue($this->rendersCspHeader($request));
    }

    public function testVisitorCannotRemoveCspHeader(): void
    {
        $proxied = $this->createRequest('GET', '/');
        $this->failProxying($proxied);
        $marks = $proxied->getMetadata();
        $this->assertNotEmpty($marks);

        $request = $this->createRequest('GET', '/', $marks);
        $request->setParams($marks);
        $request->setQueryValue($marks);
        $request->setPostValue($marks);
        $request->getHeaders()->addHeaders($marks);

        $this->assertTrue($this->rendersCspHeader($request));
    }

    private function collectScriptHashes(bool $active, ConsentReader $consentReader): array
    {
        $policyFactory = $this->mockGenerated(FetchPolicyFactory::class);
        $policyFactory->method('create')->willReturnCallback(function (array $data) {
            return new FetchPolicy(
                $data['id'],
                $data['noneAllowed'],
                [],
                [],
                false,
                false,
                false,
                [],
                $data['hashValues']
            );
        });
        $plugin = $this->createPlugin($active, $consentReader, $policyFactory);
        $this->execute($plugin, $this->createRequest('GET', '/'));

        $hashes = [];
        foreach ($this->collector->collect() as $policy) {
            $this->assertSame('script-src', $policy->getId());
            $hashes = array_merge($hashes, array_keys($policy->getHashes()));
        }

        return $hashes;
    }

    private function rendersCspHeader(HttpRequest $request): bool
    {
        $policyFactory = $this->mockGenerated(FetchPolicyFactory::class);
        $plugin = $this->createPlugin(false, $this->createConsentReader(false), $policyFactory);

        return $this->execute($plugin, $request);
    }

    private function createPlugin(
        bool $active,
        ConsentReader $consentReader,
        FetchPolicyFactory $policyFactory
    ): CspObserverPlugin {
        $configProvider = $this->createMock(ConfigProvider::class);
        $configProvider->method('isActive')->willReturn($active);
        $snippetProvider = $this->createMock(SnippetProvider::class);
        $snippetProvider->method('getHtml')->willReturn(self::SNIPPET);

        return new CspObserverPlugin(
            $configProvider,
            $policyFactory,
            $this->collector,
            $this->createMock(StoreManagerInterface::class),
            $snippetProvider,
            $this->proxyContext,
            $consentReader
        );
    }

    private function execute(CspObserverPlugin $plugin, HttpRequest $request): bool
    {
        $rendered = false;
        $plugin->aroundExecute(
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

    private function mockGenerated(string $className): MockObject
    {
        // createMock() rejects a factory class that Magento has not generated yet
        return $this->getMockBuilder($className)->disableOriginalConstructor()->getMock();
    }
}
