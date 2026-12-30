<?php

namespace Stape\Gtm\Test\Unit;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Request\PathInfo;
use Magento\Framework\App\Route\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Stdlib\Cookie\CookieReaderInterface;
use Magento\Framework\Stdlib\StringUtils;
use Magento\Store\App\Request\PathInfoProcessor;
use Magento\Store\App\Request\StorePathInfoValidator;

trait CreatesRequest
{
    private function createRequest(
        string $method,
        string $uri,
        array $cookies = [],
        string $baseUrl = '',
        ?string $storeCode = null
    ): HttpRequest {
        $cookieReader = $this->createMock(CookieReaderInterface::class);
        $cookieReader->method('getCookie')->willReturnCallback(
            function ($name, $default = null) use ($cookies) {
                return $cookies[$name] ?? $default;
            }
        );
        $validator = $this->createMock(StorePathInfoValidator::class);
        $validator->method('getValidStoreCode')->willReturn($storeCode);

        $request = new HttpRequest(
            $cookieReader,
            new StringUtils(),
            $this->createMock(ConfigInterface::class),
            new PathInfoProcessor($validator),
            $this->createMock(ObjectManagerInterface::class),
            null,
            [],
            new PathInfo()
        );
        $request->setMethod($method);
        $request->setBaseUrl($baseUrl);
        $request->setRequestUri($uri);

        return $request;
    }
}
