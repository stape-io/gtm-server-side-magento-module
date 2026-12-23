<?php

namespace Stape\Gtm\Controller\Id;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\SbpCookie;

/**
 * Gives the visitor an _sbp cookie when the page asks for it: after marketing consent, or without any consent signal
 */
class Create extends Action implements HttpPostActionInterface, CsrfAwareActionInterface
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
     * Define class dependencies
     *
     * @param Context $context
     * @param ConfigProvider $configProvider
     * @param SbpCookie $sbpCookie
     */
    public function __construct(
        Context $context,
        ConfigProvider $configProvider,
        SbpCookie $sbpCookie
    ) {
        parent::__construct($context);
        $this->configProvider = $configProvider;
        $this->sbpCookie = $sbpCookie;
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
     * @return ResponseInterface
     */
    public function execute()
    {
        if ($this->configProvider->waitsForMarketingConsent()) {
            $this->sbpCookie->setIfMissing(bin2hex(random_bytes(32)));
        }

        $response = $this->getResponse();
        $response->setNoCacheHeaders();
        $response->setHttpResponseCode(204);

        return $response;
    }
}
