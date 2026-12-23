<?php

namespace Stape\Gtm\Controller\Router;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Stape\Gtm\Controller\Id\Create;
use Stape\Gtm\Model\IdEndpoint;

/**
 * Matches the endpoint that sets the _sbp cookie.
 *
 * A route in routes.xml would open every controller of the module under its front name.
 */
class IdCreate implements RouterInterface
{
    /**
     * @var ActionFactory $actionFactory
     */
    private $actionFactory;

    /**
     * @var IdEndpoint $idEndpoint
     */
    private $idEndpoint;

    /**
     * Define class dependencies
     *
     * @param ActionFactory $actionFactory
     * @param IdEndpoint $idEndpoint
     */
    public function __construct(
        ActionFactory $actionFactory,
        IdEndpoint $idEndpoint
    ) {
        $this->actionFactory = $actionFactory;
        $this->idEndpoint = $idEndpoint;
    }

    /**
     * Match requests to the endpoint
     *
     * @param RequestInterface $request
     * @return ActionInterface|null
     */
    public function match(RequestInterface $request)
    {
        return $this->idEndpoint->isRequested($request) ? $this->actionFactory->create(Create::class) : null;
    }
}
