<?php

namespace Stape\Gtm\Plugin;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\SbpCookie;
use Magento\Framework\App\Response\Http as HttpResponse;

class HttpPlugin
{
    public const CACHE_TAG = SbpCookie::DOMAIN_CACHE_TAG;

    /*
     * Cookie name
     */
    public const COOKIE_NAME = SbpCookie::NAME;

    /*
     * Cookie lifetime
     */
    public const COOKIE_LIFETIME = SbpCookie::LIFETIME;

    /**
     * @var SbpCookie $sbpCookie
     */
    private $sbpCookie;

    /**
     * @var ConfigProvider $config
     */
    private $config;

    /**
     * @var \Magento\Framework\App\HttpRequestInterface $request
     */
    private $remoteAddress;

    /**
     * @var EncryptorInterface $encryptor
     */
    private $encryptor;

    /**
     * Define class dependencies
     *
     * @param SbpCookie $sbpCookie
     * @param RemoteAddress $remoteAddress
     * @param ConfigProvider $configProvider
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        SbpCookie $sbpCookie,
        RemoteAddress $remoteAddress,
        ConfigProvider $configProvider,
        EncryptorInterface $encryptor
    ) {
        $this->sbpCookie = $sbpCookie;
        $this->config = $configProvider;
        $this->remoteAddress = $remoteAddress;
        $this->encryptor = $encryptor;
    }

    /**
     * Generate cookie value
     *
     * @return string
     */
    private function generateCookieValue()
    {
        return $this->encryptor->hash(implode(':', [
            $this->remoteAddress->getRemoteAddress(),
            time(),
            uniqid()
        ]));
    }

    /**
     * Setting _sbp cookie
     *
     * @param HttpResponse $subject
     * @return void
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Stdlib\Cookie\CookieSizeLimitReachedException
     * @throws \Magento\Framework\Stdlib\Cookie\FailureToSendException
     */
    public function beforeSendResponse(HttpResponse $subject)
    {
        if (!$this->config->isActive() || !$this->config->useCookieKeeper()) {
            $this->sbpCookie->delete();
            return;
        }

        if ($this->config->waitsForMarketingConsent()) {
            return;
        }

        $this->sbpCookie->set($this->sbpCookie->get() ?? $this->generateCookieValue());
    }
}
