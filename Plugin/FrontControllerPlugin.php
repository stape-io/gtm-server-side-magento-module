<?php

namespace Stape\Gtm\Plugin;

use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\RequestInterface;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\Http\NotCacheableResponse;
use Stape\Gtm\Model\SbpCookie;
use Stape\Gtm\Model\SbpEndpoint;

class FrontControllerPlugin
{
    /**
     * @var SbpEndpoint $sbpEndpoint
     */
    private $sbpEndpoint;

    /**
     * @var ConfigProvider $configProvider
     */
    private $configProvider;

    /**
     * @var SbpCookie $sbpCookie
     */
    private $sbpCookie;

    /**
     * @var NotCacheableResponse $notCacheableResponse
     */
    private $notCacheableResponse;

    /**
     * Define class dependencies
     *
     * @param SbpEndpoint $sbpEndpoint
     * @param ConfigProvider $configProvider
     * @param SbpCookie $sbpCookie
     * @param NotCacheableResponse $notCacheableResponse
     */
    public function __construct(
        SbpEndpoint $sbpEndpoint,
        ConfigProvider $configProvider,
        SbpCookie $sbpCookie,
        NotCacheableResponse $notCacheableResponse
    ) {
        $this->sbpEndpoint = $sbpEndpoint;
        $this->configProvider = $configProvider;
        $this->sbpCookie = $sbpCookie;
        $this->notCacheableResponse = $notCacheableResponse;
    }

    /**
     * Answer the endpoint that sets _sbp before core's plugins and routing
     *
     * A login-only store redirects guests, and the endpoint opens no session, so a signed-in customer would be
     * redirected too. Core's page cache plugins would renew private_content_version, and on Hyva the next page
     * would reload the customer's sections.
     *
     * @param FrontControllerInterface $subject
     * @param callable $proceed
     * @param RequestInterface $request
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Stdlib\Cookie\CookieSizeLimitReachedException
     * @throws \Magento\Framework\Stdlib\Cookie\FailureToSendException
     */
    public function aroundDispatch(FrontControllerInterface $subject, callable $proceed, RequestInterface $request)
    {
        if (!$this->sbpEndpoint->isRequested($request)) {
            return $proceed($request);
        }

        if ($this->configProvider->waitsForMarketingConsent()) {
            $this->sbpCookie->setIfMissing(bin2hex(random_bytes(32)));
        }

        $this->notCacheableResponse->setNoCacheHeaders();
        $this->notCacheableResponse->setHttpResponseCode(204);

        return $this->notCacheableResponse;
    }
}
