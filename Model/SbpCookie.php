<?php

namespace Stape\Gtm\Model;

use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;

class SbpCookie
{
    private const NAME = '_sbp';
    private const LIFETIME = 63072000;

    /**
     * @var CookieManagerInterface $cookieManager
     */
    private $cookieManager;

    /**
     * @var CookieMetadataFactory $cookieMetadataFactory
     */
    private $cookieMetadataFactory;

    /**
     * @var CookieDomain $cookieDomain
     */
    private $cookieDomain;

    /**
     * Define class dependencies
     *
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param CookieDomain $cookieDomain
     */
    public function __construct(
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        CookieDomain $cookieDomain
    ) {
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->cookieDomain = $cookieDomain;
    }

    /**
     * Retrieve the value sent by the browser
     *
     * @return string|null
     */
    public function get()
    {
        return $this->cookieManager->getCookie(self::NAME);
    }

    /**
     * Set the cookie
     *
     * @param string $value
     * @return void
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Stdlib\Cookie\CookieSizeLimitReachedException
     * @throws \Magento\Framework\Stdlib\Cookie\FailureToSendException
     */
    public function set($value)
    {
        $this->cookieManager->setPublicCookie(self::NAME, $value, $this->createMetadata());
    }

    /**
     * Set the cookie unless the browser already has it
     *
     * @param string $value
     * @return void
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Stdlib\Cookie\CookieSizeLimitReachedException
     * @throws \Magento\Framework\Stdlib\Cookie\FailureToSendException
     */
    public function setIfMissing($value)
    {
        if ($this->get() === null) {
            $this->set($value);
        }
    }

    /**
     * Delete the cookie if the browser has it
     *
     * @return void
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Stdlib\Cookie\FailureToSendException
     */
    public function delete()
    {
        if ($this->get() !== null) {
            $this->cookieManager->deleteCookie(self::NAME, $this->createMetadata());
        }
    }

    /**
     * Create cookie metadata
     *
     * @return \Magento\Framework\Stdlib\Cookie\PublicCookieMetadata
     */
    private function createMetadata()
    {
        return $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setHttpOnly(false)
            ->setSecure(true)
            ->setDuration(self::LIFETIME)
            ->setPath('/')
            ->setDomain('.' . $this->cookieDomain->getDomain());
    }
}
