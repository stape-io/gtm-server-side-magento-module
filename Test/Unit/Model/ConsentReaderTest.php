<?php

namespace Stape\Gtm\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use Stape\Gtm\Test\Unit\CreatesConsentReader;

class ConsentReaderTest extends TestCase
{
    use CreatesConsentReader;

    /**
     * @dataProvider storeUrlProvider
     */
    public function testScriptIsTheReaderFileAndItsCall(string $storeUrl, string $endpoint): void
    {
        $reader = file_get_contents(dirname(__DIR__, 3) . '/view/base/templates/html/gtm/consent-reader.js');
        $call = <<<JS
stapeConsentReader({
  endpoint: {$endpoint},
  cookieDomains: location.hostname.split('.').map(function (label, index, labels) {
    return labels.slice(index).join('.');
  })
});
JS;

        $this->assertSame(
            "(function () {\n" . $reader . "\n" . $call . "\n})();",
            $this->createConsentReader(true, $storeUrl)->getScript()
        );
    }

    public static function storeUrlProvider(): array
    {
        return [
            'domain root' => ['https://shop.example.com/', '"\/stape_keeper\/id\/create"'],
            'port' => ['https://shop.example.com:8443/', '"\/stape_keeper\/id\/create"'],
            'subfolder, index.php and store code' => [
                'https://example.com/shop/index.php/second_store/',
                '"\/shop\/index.php\/second_store\/stape_keeper\/id\/create"',
            ],
        ];
    }

    public function testNoScriptWhenNotWaiting(): void
    {
        $this->assertSame('', $this->createConsentReader(false)->getScript());
    }
}
