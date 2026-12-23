<?php

namespace Stape\Gtm\Test\Unit\Controller\Router;

use Magento\Framework\App\ActionFactory;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Controller\Id\Create;
use Stape\Gtm\Controller\Router\IdCreate;
use Stape\Gtm\Model\IdEndpoint;
use Stape\Gtm\Test\Unit\CreatesRequest;

class IdCreateTest extends TestCase
{
    use CreatesRequest;

    /**
     * @dataProvider matchingProvider
     */
    public function testMatches(string $uri, string $baseUrl, ?string $storeCode): void
    {
        $action = $this->createMock(Create::class);
        $actionFactory = $this->createMock(ActionFactory::class);
        $actionFactory->method('create')->with(Create::class)->willReturn($action);

        $router = new IdCreate($actionFactory, new IdEndpoint());

        $this->assertSame($action, $router->match($this->createRequest('POST', $uri, [], $baseUrl, $storeCode)));
    }

    public static function matchingProvider(): array
    {
        return [
            'exact path' => ['/stape_keeper/id/create', '', null],
            'trailing slash' => ['/stape_keeper/id/create/', '', null],
            'query string' => ['/stape_keeper/id/create?a=b', '', null],
            'store code' => ['/second_store/stape_keeper/id/create', '', 'second_store'],
            'subfolder' => ['/shop/stape_keeper/id/create', '/shop', null],
            'subfolder and store code' => ['/shop/second_store/stape_keeper/id/create', '/shop', 'second_store'],
        ];
    }

    /**
     * @dataProvider notMatchingProvider
     */
    public function testLeavesOtherRequestsAlone(string $method, string $uri): void
    {
        $actionFactory = $this->createMock(ActionFactory::class);
        $actionFactory->expects($this->never())->method('create');

        $router = new IdCreate($actionFactory, new IdEndpoint());

        $this->assertNull($router->match($this->createRequest($method, $uri)));
    }

    public static function notMatchingProvider(): array
    {
        return [
            'GET on the exact path' => ['GET', '/stape_keeper/id/create'],
            'HEAD on the exact path' => ['HEAD', '/stape_keeper/id/create'],
            'path under it' => ['POST', '/stape_keeper/id/create/more'],
            'path above it' => ['POST', '/stape_keeper/id'],
            'similar end' => ['POST', '/stape_keeper/id/created'],
            'similar beginning' => ['POST', '/my_stape_keeper/id/create'],
            'another controller of the module' => ['POST', '/stape_keeper/sameorigin/proxy'],
            'unknown store code' => ['POST', '/no_such_store/stape_keeper/id/create'],
        ];
    }
}
