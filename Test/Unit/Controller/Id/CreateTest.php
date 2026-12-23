<?php

namespace Stape\Gtm\Test\Unit\Controller\Id;

use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Response\Http as HttpResponse;
use Stape\Gtm\Controller\Id\Create;
use Stape\Gtm\Test\Unit\Fake\CookieManager;
use Stape\Gtm\Test\Unit\SbpCookieTestCase;

class CreateTest extends SbpCookieTestCase
{
    public function testSetsNewRandomValueForEachVisitorWhileWaiting(): void
    {
        $firstVisitor = new CookieManager([]);
        $secondVisitor = new CookieManager([]);

        $this->post(true, $firstVisitor);
        $this->post(true, $secondVisitor);

        $firstValue = $firstVisitor->sent[0]['_sbp'];
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $firstValue);
        $this->assertSent([$firstValue], $firstVisitor);
        $this->assertNotSame($firstValue, $secondVisitor->sent[0]['_sbp']);
    }

    public function testKeepsExistingValue(): void
    {
        $cookieManager = new CookieManager(['_sbp' => self::EXISTING_VALUE]);

        $this->post(true, $cookieManager);

        $this->assertSent([], $cookieManager);
    }

    public function testSetsNothingWhenNotWaiting(): void
    {
        $cookieManager = new CookieManager([]);

        $this->post(false, $cookieManager);

        $this->assertSent([], $cookieManager);
    }

    private function post(bool $waits, CookieManager $cookieManager): void
    {
        $configProvider = $this->createConfigProvider(true, true, $waits);
        $response = $this->createMock(HttpResponse::class);
        $response->expects($this->once())->method('setNoCacheHeaders');
        $response->expects($this->once())->method('setHttpResponseCode')->with(204);

        $context = $this->createMock(Context::class);
        $context->method('getResponse')->willReturn($response);

        $controller = new Create($context, $configProvider, $this->createSbpCookie($configProvider, $cookieManager));

        $this->assertSame($response, $controller->execute());
    }
}
