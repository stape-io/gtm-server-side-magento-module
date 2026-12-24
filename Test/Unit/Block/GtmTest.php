<?php

namespace Stape\Gtm\Test\Unit\Block;

use Magento\Framework\Escaper;
use Magento\Framework\Math\Random;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\View\Helper\SecureHtmlRender\HtmlRenderer;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Block\Gtm;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\ConsentReader;
use Stape\Gtm\Model\Datalayer\Formatter\Event as EventFormatter;
use Stape\Gtm\Model\Http\UriFactory;
use Stape\Gtm\Model\SameOrigin\BasePath;
use Stape\Gtm\Model\SnippetProvider;

class GtmTest extends TestCase
{
    private const STORED_SNIPPET = '<script>stored snippet</script>';

    /**
     * @dataProvider loaderProvider
     */
    public function testSnippetHtml(string $script, string $storedSnippet, bool $cookieKeeper, string $expected): void
    {
        $this->assertSame($expected, $this->createBlock($script, $storedSnippet, $cookieKeeper)->getGtmSnippetHtml());
    }

    public static function loaderProvider(): array
    {
        $reader = 'if (a < b && c) { read("consent"); }';
        $readerTag = '<script>' . $reader . '</script>';

        return [
            'waiting, stored snippet' => [$reader, self::STORED_SNIPPET, true, $readerTag . self::STORED_SNIPPET],
            'waiting, fallback snippet' => [$reader, '', true, $readerTag . 'stape.gtm.advanced'],
            'not waiting, stored snippet' => ['', self::STORED_SNIPPET, true, self::STORED_SNIPPET],
            'not waiting, fallback snippet' => ['', '', true, 'stape.gtm.advanced'],
            'cookie keeper off' => ['', '', false, 'stape.gtm.default'],
        ];
    }

    private function createBlock(string $script, string $storedSnippet, bool $cookieKeeper): Gtm
    {
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getChildName')->willReturnArgument(1);
        $layout->method('renderElement')->willReturnArgument(0);
        $context = $this->createMock(Context::class);
        $context->method('getLayout')->willReturn($layout);
        $context->method('getStoreManager')->willReturn($this->createMock(StoreManagerInterface::class));

        $configProvider = $this->createMock(ConfigProvider::class);
        $configProvider->method('useCookieKeeper')->willReturn($cookieKeeper);
        $snippetProvider = $this->createMock(SnippetProvider::class);
        $snippetProvider->method('getHtml')->willReturn($storedSnippet);
        $consentReader = $this->createMock(ConsentReader::class);
        $consentReader->method('getScript')->willReturn($script);

        return new Gtm(
            $context,
            $configProvider,
            $this->createMock(EventFormatter::class),
            $this->createMock(BasePath::class),
            $snippetProvider,
            new UriFactory(),
            $consentReader,
            new SecureHtmlRenderer(new HtmlRenderer(new Escaper()), new Random())
        );
    }
}
