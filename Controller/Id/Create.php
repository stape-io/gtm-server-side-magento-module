<?php

namespace Stape\Gtm\Controller\Id;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\SbpCookie;

/**
 * Gives the visitor an _sbp cookie once the browser reports marketing consent
 */
class Create implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @var ConfigProvider $configProvider
     */
    private $configProvider;

    /**
     * @var SbpCookie $sbpCookie
     */
    private $sbpCookie;

    /**
     * @var HttpResponse $response
     */
    private $response;

    /**
     * Define class dependencies
     *
     * @param ConfigProvider $configProvider
     * @param SbpCookie $sbpCookie
     * @param HttpResponse $response
     */
    public function __construct(
        ConfigProvider $configProvider,
        SbpCookie $sbpCookie,
        HttpResponse $response
    ) {
        $this->configProvider = $configProvider;
        $this->sbpCookie = $sbpCookie;
        $this->response = $response;
    }

    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

    /**
     * Execute controller logic
     *
     * @return HttpResponse
     */
    public function execute()
    {
        if ($this->configProvider->waitsForMarketingConsent()) {
            $this->sbpCookie->setIfMissing(bin2hex(random_bytes(32)));
        }

        $this->response->setNoCacheHeaders();
        $this->response->setHttpResponseCode(204);

        return $this->response;
    }
}
