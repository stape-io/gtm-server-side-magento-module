<?php

namespace Stape\Gtm\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use Stape\Gtm\Test\Unit\CreatesConsentReader;

class ConsentReaderTest extends TestCase
{
    use CreatesConsentReader;

    /**
     * @dataProvider pageProvider
     */
    public function testScriptIsTheReaderFileAndItsCall(string $host, string $storeUrl, string $config): void
    {
        $reader = file_get_contents(dirname(__DIR__, 3) . '/view/base/templates/html/gtm/consent-reader.js');

        $this->assertSame(
            "(function () {\n" . $reader . "\nstapeConsentReader(" . $config . ");\n})();",
            $this->createConsentReader(true, $host, $storeUrl)->getScript()
        );
    }

    public static function pageProvider(): array
    {
        $endpoint = '"endpoint":"\/stape_keeper\/id\/create"';

        return [
            'subdomain' => [
                'shop.example.com',
                'https://shop.example.com/',
                '{' . $endpoint . ',"cookieDomains":[".shop.example.com",".example.com"]}',
            ],
            'public suffix of two labels' => [
                'example.co.uk',
                'https://example.co.uk/',
                '{' . $endpoint . ',"cookieDomains":[".example.co.uk",".co.uk"]}',
            ],
            'port' => [
                'example.com:8443',
                'https://example.com:8443/',
                '{' . $endpoint . ',"cookieDomains":[".example.com"]}',
            ],
            'host without a dot' => [
                'localhost',
                'http://localhost/',
                '{' . $endpoint . ',"cookieDomains":[]}',
            ],
            'IP address' => [
                '127.0.0.1',
                'http://127.0.0.1/',
                '{' . $endpoint . ',"cookieDomains":[]}',
            ],
            'subfolder, index.php and store code' => [
                'example.com',
                'https://example.com/shop/index.php/second_store/',
                '{"endpoint":"\/shop\/index.php\/second_store\/stape_keeper\/id\/create",'
                    . '"cookieDomains":[".example.com"]}',
            ],
            'markup in the Host header' => [
                '</script>.example.com',
                'https://example.com/',
                '{' . $endpoint . ',"cookieDomains":[".\u003C\/script\u003E.example.com",".example.com"]}',
            ],
        ];
    }

    public function testNoScriptWhenNotWaiting(): void
    {
        $this->assertSame('', $this->createConsentReader(false)->getScript());
    }
}
