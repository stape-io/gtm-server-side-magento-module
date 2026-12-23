<?php

namespace Stape\Gtm\Plugin;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfig;
use Magento\Framework\Session\SessionStartChecker;
use Stape\Gtm\Model\IdEndpoint;

class SessionStartCheckerPlugin
{
    /**
     * @var HttpRequest $request
     */
    private $request;

    /**
     * @var SessionConfig $sessionConfig
     */
    private $sessionConfig;

    /**
     * @var IdEndpoint $idEndpoint
     */
    private $idEndpoint;

    /**
     * Define class dependencies
     *
     * @param HttpRequest $request
     * @param SessionConfig $sessionConfig
     * @param IdEndpoint $idEndpoint
     */
    public function __construct(
        HttpRequest $request,
        SessionConfig $sessionConfig,
        IdEndpoint $idEndpoint
    ) {
        $this->request = $request;
        $this->sessionConfig = $sessionConfig;
        $this->idEndpoint = $idEndpoint;
    }

    /**
     * Keep the endpoint from opening a session for a visitor who has none
     *
     * The browser may be opening one with its first add to cart at the same time, and a second
     * session cookie would replace it and lose the cart.
     *
     * @param SessionStartChecker $subject
     * @param bool $result
     * @return bool
     */
    public function afterCheck(SessionStartChecker $subject, $result)
    {
        if (!$result || !$this->idEndpoint->isRequested($this->request)) {
            return $result;
        }

        return !empty($this->request->getCookie($this->sessionConfig->getName() ?: session_name()));
    }
}
