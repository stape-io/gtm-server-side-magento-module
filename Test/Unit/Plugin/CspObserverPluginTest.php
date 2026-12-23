<?php

namespace Stape\Gtm\Test\Unit\Plugin;

use Magento\Csp\Model\Collector\DynamicCollector;
use Magento\Csp\Model\Collector\FetchPolicyMerger;
use Magento\Csp\Model\Policy\FetchPolicy;
use Magento\Csp\Model\Policy\FetchPolicyFactory;
use Magento\Framework\Escaper;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\View\Helper\SecureHtmlRender\HtmlRenderer;
use Magento\Framework\View\Helper\SecureHtmlRender\TagData;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\ConsentReader;
use Stape\Gtm\Model\SameOrigin\ProxyContext;
use Stape\Gtm\Model\SnippetProvider;
use Stape\Gtm\Plugin\CspObserverPlugin;
use Stape\Gtm\Test\Unit\CreatesConsentReader;

class CspObserverPluginTest extends TestCase
{
    use CreatesConsentReader;

    private const SNIPPET = "<script>\nloader();\n</script><script src=\"https://example.com/a.js\"></script>";
    private const SNIPPET_HASH = '6ijz+jYcwbdPRGsZ8G99BBXh272ZdxXuvy3/PugeDfY=';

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

    private function collectScriptHashes(bool $active, ConsentReader $consentReader): array
    {
        $configProvider = $this->createMock(ConfigProvider::class);
        $configProvider->method('isActive')->willReturn($active);
        $snippetProvider = $this->createMock(SnippetProvider::class);
        $snippetProvider->method('getHtml')->willReturn(self::SNIPPET);
        $policyFactory = $this->createMock(FetchPolicyFactory::class);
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
        $collector = new DynamicCollector(new FetchPolicyMerger());

        $plugin = new CspObserverPlugin(
            $configProvider,
            $policyFactory,
            $collector,
            $this->createMock(StoreManagerInterface::class),
            $snippetProvider,
            new ProxyContext(),
            $consentReader
        );
        $plugin->aroundExecute($this->createMock(ObserverInterface::class), function () {
        }, new Observer());

        $hashes = [];
        foreach ($collector->collect() as $policy) {
            $this->assertSame('script-src', $policy->getId());
            $hashes = array_merge($hashes, array_keys($policy->getHashes()));
        }

        return $hashes;
    }
}
