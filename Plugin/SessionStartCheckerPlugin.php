<?php

namespace Stape\Gtm\Plugin;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Session\SessionStartChecker;
use Stape\Gtm\Model\SbpEndpoint;

class SessionStartCheckerPlugin
{
    /**
     * @var HttpRequest $request
     */
    private $request;

    /**
     * @var SbpEndpoint $sbpEndpoint
     */
    private $sbpEndpoint;

    /**
     * Define class dependencies
     *
     * @param HttpRequest $request
     * @param SbpEndpoint $sbpEndpoint
     */
    public function __construct(
        HttpRequest $request,
        SbpEndpoint $sbpEndpoint
    ) {
        $this->request = $request;
        $this->sbpEndpoint = $sbpEndpoint;
    }

    /**
     * Keep the endpoint from opening a session
     *
     * Core's front controller opens one in its constructor, before any plugin runs. An add to cart may run at
     * the same time, and a second session cookie, or the session as it was before the add written back after
     * it, would lose the cart.
     *
     * @param SessionStartChecker $subject
     * @param bool $result
     * @return bool
     */
    public function afterCheck(SessionStartChecker $subject, $result)
    {
        return $result && !$this->sbpEndpoint->isRequested($this->request);
    }
}
