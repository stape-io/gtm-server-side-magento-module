<?php

namespace Stape\Gtm\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\RequestInterface as HttpRequest;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Pdp\Domain;
use Pdp\Rules;

/**
 * The _sbp cookie, which holds the visitor ID for Cookie Keeper
 */
class SbpCookie
{
    /*
     * Cookie name
     */
    private const NAME = '_sbp';

    /*
     * Cookie lifetime
     */
    private const LIFETIME = 63072000;

    /*
     * Cache key prefix for the cookie domain
     */
    private const DOMAIN_CACHE_KEY_PREFIX = 'STAPE_COOKIE_DOMAIN';

    /**
     * @var CookieManagerInterface $cookieManager
     */
    private $cookieManager;

    /**
     * @var CookieMetadataFactory $cookieMetadataFactory
     */
    private $cookieMetadataFactory;

    /**
     * @var ConfigProvider $configProvider
     */
    private $configProvider;

    /**
     * @var HttpRequest $request
     */
    private $request;

    /**
     * @var CacheInterface $cache
     */
    private $cache;

    /**
     * @var StoreManagerInterface $storeManager
     */
    private $storeManager;

    /**
     * Define class dependencies
     *
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param ConfigProvider $configProvider
     * @param HttpRequest $request
     * @param CacheInterface $cache
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        ConfigProvider $configProvider,
        HttpRequest $request,
        CacheInterface $cache,
        StoreManagerInterface $storeManager
    ) {
        $this->cookieManager = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->configProvider = $configProvider;
        $this->request = $request;
        $this->cache = $cache;
        $this->storeManager = $storeManager;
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
            ->setDomain('.' . $this->getDomain());
    }

    /**
     * Retrieve cache key
     *
     * @return string
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    private function getDomainCacheKey()
    {
        return implode('_', [self::DOMAIN_CACHE_KEY_PREFIX, '_STORE_', $this->storeManager->getStore()->getId()]);
    }

    /**
     * Retrieve cookie domain
     *
     * @return string
     */
    private function getDomain()
    {
        try {
            if ($cacheValue = $this->cache->load($this->getDomainCacheKey())) {
                return $cacheValue;
            }

            $domainListUrl = (string) $this->configProvider->getDomainListUrl();
            if ($domainListUrl === '') {
                return $this->request->getHttpHost();
            }

            $publicSuffixList = Rules::fromPath($domainListUrl);
            $domain = Domain::fromIDNA2008($this->request->getHttpHost());
            $result = $publicSuffixList->resolve($domain);
            $cacheValue = $result->registrableDomain()->toString();
            $this->cache->save($cacheValue, $this->getDomainCacheKey());
            return $cacheValue;
        } catch (\Throwable $e) {
            return $this->request->getHttpHost();
        }
    }
}
