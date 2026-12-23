<?php

namespace Stape\Gtm\Plugin;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Session\SessionStartChecker;
use Stape\Gtm\Model\IdEndpoint;

class SessionStartCheckerPlugin
{
    /**
     * @var HttpRequest $request
     */
    private $request;

    /**
     * @var IdEndpoint $idEndpoint
     */
    private $idEndpoint;

    /**
     * Define class dependencies
     *
     * @param HttpRequest $request
     * @param IdEndpoint $idEndpoint
     */
    public function __construct(
        HttpRequest $request,
        IdEndpoint $idEndpoint
    ) {
        $this->request = $request;
        $this->idEndpoint = $idEndpoint;
    }

    /**
     * Keep the endpoint from opening a session
     *
     * Core's RegisterFormKeyFromCookie opens one, and no sort order reliably puts the endpoint's plugin before
     * it. An add to cart may run at the same time, and a second session cookie, or the session as it was before
     * the add written back after it, would lose the cart.
     *
     * @param SessionStartChecker $subject
     * @param bool $result
     * @return bool
     */
    public function afterCheck(SessionStartChecker $subject, $result)
    {
        return $result && !$this->idEndpoint->isRequested($this->request);
    }
}
